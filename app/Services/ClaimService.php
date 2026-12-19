<?php

/** TelUFound - Transactional ownership-claim workflow. */

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Notifications\ClaimDecided;
use App\Notifications\ClaimReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClaimService
{
    public function submit(Item $item, User $claimant, string $evidence): Claim
    {
        return DB::transaction(function () use ($item, $claimant, $evidence): Claim {
            $item = Item::query()->lockForUpdate()->findOrFail($item->id);
            if ($item->type !== ItemType::Found || $item->status !== ItemStatus::Active || $item->user_id === $claimant->id) {
                throw ValidationException::withMessages(['claim' => 'Klaim tidak dapat diajukan untuk laporan ini.']);
            }

            if (Claim::query()->where('item_id', $item->id)->where('claimant_id', $claimant->id)->exists()) {
                throw ValidationException::withMessages(['claim' => 'Anda sudah pernah mengajukan klaim pada laporan ini.']);
            }

            $claim = Claim::query()->create([
                'item_id' => $item->id,
                'claimant_id' => $claimant->id,
                'evidence' => $evidence,
            ]);
            $item->update(['status' => ItemStatus::ClaimInProgress]);

            DB::afterCommit(fn (): mixed => $item->user->notify(new ClaimReceived($claim->load('claimant', 'item'))));

            return $claim;
        });
    }

    public function decide(Claim $claim, User $decider, bool $accepted, ?string $note = null): Claim
    {
        return DB::transaction(function () use ($claim, $decider, $accepted, $note): Claim {
            $claim = Claim::query()->with('item')->lockForUpdate()->findOrFail($claim->id);
            if ($claim->status !== ClaimStatus::Pending) {
                throw ValidationException::withMessages(['claim' => 'Klaim ini sudah diproses.']);
            }

            $claim->update([
                'status' => $accepted ? ClaimStatus::Accepted : ClaimStatus::Rejected,
                'decider_id' => $decider->id,
                'decision_note' => $note,
                'resolved_at' => now(),
            ]);

            if ($accepted) {
                Claim::query()
                    ->where('item_id', $claim->item_id)
                    ->where('id', '!=', $claim->id)
                    ->where('status', ClaimStatus::Pending->value)
                    ->update(['status' => ClaimStatus::Rejected, 'decision_note' => 'Barang telah diklaim oleh pengguna lain.', 'resolved_at' => now()]);
                $claim->item->update(['status' => ItemStatus::Completed]);
            } elseif (! $claim->item->claims()->where('status', ClaimStatus::Pending->value)->exists()) {
                $claim->item->update(['status' => ItemStatus::Active]);
            }

            DB::afterCommit(fn (): mixed => $claim->claimant->notify(new ClaimDecided($claim->load('item'), $accepted)));

            return $claim->fresh(['item', 'claimant', 'decider']);
        });
    }

    public function cancel(Claim $claim): Claim
    {
        $claim->update(['status' => ClaimStatus::Cancelled, 'resolved_at' => now()]);
        if (! $claim->item->claims()->where('status', ClaimStatus::Pending->value)->exists()) {
            $claim->item->update(['status' => ItemStatus::Active]);
        }

        return $claim->fresh();
    }
}
