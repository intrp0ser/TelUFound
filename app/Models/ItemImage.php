<?php

/** TelUFound - Processed image record for an item report. */

namespace App\Models;

use Database\Factories\ItemImageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemImage extends Model
{
    /** @use HasFactory<ItemImageFactory> */
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'item_id', 'public_path', 'thumbnail_path', 'perceptual_hash',
        'color_histogram', 'redactions', 'original_bytes', 'processed_bytes',
        'width', 'height',
    ];

    protected function casts(): array
    {
        return ['color_histogram' => 'array', 'redactions' => 'array'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
