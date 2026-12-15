<?php

/** TelUFound - Authorization rules for report ownership and sensitive media. */

namespace App\Policies;

use App\Models\Item;
use App\Models\User;

class ItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Item $item): bool
    {
        return $user->is_active && (! $item->is_hidden || $item->user_id === $user->id || $user->isAdmin());
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, Item $item): bool
    {
        return $item->user_id === $user->id && $user->is_active;
    }

    public function delete(User $user, Item $item): bool
    {
        return $user->is_active && $item->user_id === $user->id;
    }

    public function close(User $user, Item $item): bool
    {
        return $item->user_id === $user->id && $user->is_active;
    }

    public function before(User $user, string $ability): ?bool
    {
        return $user->is_active && $user->isAdmin() ? true : null;
    }
}
