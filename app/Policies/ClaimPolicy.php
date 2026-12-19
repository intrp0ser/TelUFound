<?php

/** TelUFound - Authorization rules for ownership-claim decisions. */

namespace App\Policies;

use App\Models\Claim;
use App\Models\User;

class ClaimPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Claim $claim): bool
    {
        return $claim->claimant_id === $user->id || $claim->item->user_id === $user->id || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function cancel(User $user, Claim $claim): bool
    {
        return $claim->claimant_id === $user->id && $claim->status->value === 'menunggu';
    }

    public function decide(User $user, Claim $claim): bool
    {
        return $claim->item->user_id === $user->id || $user->isAdmin();
    }

    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }
}
