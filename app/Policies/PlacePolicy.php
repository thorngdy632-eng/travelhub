<?php

namespace App\Policies;

use App\Models\Place;
use App\Models\User;

class PlacePolicy
{
    public function create(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_LOCAL], true);
    }

    public function update(User $user, Place $place): bool
    {
        return $user->isAdmin()
            || ($place->user_id !== null && (int) $place->user_id === (int) $user->id);
    }

    public function delete(User $user, Place $place): bool
    {
        return $this->update($user, $place);
    }
}
