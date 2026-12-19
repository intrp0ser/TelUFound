<?php

/** TelUFound - Ownership claim for a found item. */

namespace App\Models;

use App\Enums\ClaimStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Claim extends Model
{
    /** @use HasFactory<\Database\Factories\ClaimFactory> */
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = ['item_id', 'claimant_id', 'evidence'];

    protected function casts(): array
    {
        return ['status' => ClaimStatus::class, 'resolved_at' => 'datetime'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimant_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decider_id');
    }
}
