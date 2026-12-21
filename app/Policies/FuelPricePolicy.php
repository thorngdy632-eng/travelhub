<?php
namespace App\Policies;

use App\Models\FuelPrice;
use App\Models\User;

class FuelPricePolicy
{
    public function create(User $user): bool { return $user->role === 'admin'; }
    public function update(User $user, FuelPrice $fuel): bool { return $user->role === 'admin'; }
    public function delete(User $user, FuelPrice $fuel): bool { return $user->role === 'admin'; }
}
