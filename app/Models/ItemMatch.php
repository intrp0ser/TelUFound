<?php

/** TelUFound - Scored candidate relation between opposite report types. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemMatch extends Model
{
    /** @var array<int, string> */
    protected $fillable = ['source_item_id', 'candidate_item_id', 'score', 'algorithm_data'];

    protected function casts(): array
    {
        return ['score' => 'float', 'algorithm_data' => 'array'];
    }

    public function sourceItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'source_item_id');
    }

    public function candidateItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'candidate_item_id');
    }
}
