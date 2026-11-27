<?php

namespace App\Policies;

use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, ShipmentException $exception): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR)) {
            return true;
        }

        return $user->isCustomer() && (int) $exception->shipment->customer_id === (int) $user->id;
    }

    public function update(User $user, ShipmentException $exception): bool
    {
        return $user->is_active && $user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR);
    }
}
