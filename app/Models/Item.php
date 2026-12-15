<?php

/** TelUFound - Lost or found report aggregate model. */

namespace App\Models;

use App\Enums\Category;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'user_id', 'type', 'status', 'category', 'title', 'description', 'primary_color',
        'location', 'location_detail', 'occurred_at', 'storage_location',
        'is_hidden', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ItemType::class,
            'status' => ItemStatus::class,
            'category' => Category::class,
            'occurred_at' => 'datetime',
            'closed_at' => 'datetime',
            'is_hidden' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function outgoingMatches(): HasMany
    {
        return $this->hasMany(ItemMatch::class, 'source_item_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_hidden', false);
    }

    /**
     * Apply parameter-bound list-page filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, fn (Builder $items, string $term): Builder => $items->where(function (Builder $search) use ($term): void {
                $search->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('primary_color', 'like', "%{$term}%");
            }))
            ->when($filters['category'] ?? null, fn (Builder $items, string $category): Builder => $items->where('category', $category))
            ->when($filters['location'] ?? null, fn (Builder $items, string $location): Builder => $items->where('location', $location))
            ->when($filters['type'] ?? null, fn (Builder $items, string $type): Builder => $items->where('type', $type))
            ->when($filters['status'] ?? null, fn (Builder $items, string $status): Builder => $items->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $items, string $date): Builder => $items->whereDate('occurred_at', '>=', $date))
            ->when($filters['until'] ?? null, fn (Builder $items, string $date): Builder => $items->whereDate('occurred_at', '<=', $date));
    }

    public function scopeLatestFirst(Builder $query, string $sort = 'terbaru'): Builder
    {
        return match ($sort) {
            'terlama' => $query->orderBy('occurred_at'),
            'judul' => $query->orderBy('title'),
            default => $query->latest('occurred_at'),
        };
    }
}
