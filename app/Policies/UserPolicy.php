<?php
namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool { return $user->role === 'admin'; }
    public function update(User $user, User $target): bool { return $user->role === 'admin' && ! $user->is($target); }
    public function delete(User $user, User $target): bool { return $this->update($user, $target); }
}
