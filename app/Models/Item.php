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
use Illuminate\Support\Carbon;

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

    public function removeMatches(): void
    {
        ItemMatch::query()
            ->where('source_item_id', $this->id)
            ->orWhere('candidate_item_id', $this->id)
            ->delete();
    }

    public function scopeMatchable(Builder $query): Builder
    {
        return $query->visible()
            ->where('status', ItemStatus::Active->value)
            ->whereHas('user', fn (Builder $users) => $users->where('is_active', true));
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
        $terms = preg_split('/\s+/u', trim($filters['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        foreach (array_unique($terms ?: []) as $term) {
            $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function (Builder $search) use ($pattern): void {
                foreach (['title', 'description', 'primary_color', 'location', 'location_detail'] as $column) {
                    $search->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$pattern]);
                }
            });
        }

        foreach (['category', 'location', 'type', 'status'] as $column) {
            if (isset($filters[$column]) && $filters[$column] !== '') {
                $query->where($column, $filters[$column]);
            }
        }

        if (! empty($filters['from'])) {
            $query->where('occurred_at', '>=', Carbon::parse($filters['from'])->startOfDay());
        }
        if (! empty($filters['until'])) {
            $query->where('occurred_at', '<', Carbon::parse($filters['until'])->addDay()->startOfDay());
        }

        return $query;
    }

    public function scopeLatestFirst(Builder $query, string $sort = 'terbaru'): Builder
    {
        return match ($sort) {
            'terlama' => $query->orderBy('occurred_at')->orderBy('id'),
            'judul' => $query->orderBy('title')->orderBy('id'),
            default => $query->latest('occurred_at')->orderByDesc('id'),
        };
    }
}
