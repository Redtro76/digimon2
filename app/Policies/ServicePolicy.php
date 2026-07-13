<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Service $service): bool
    {
        return $this->canAccessService($user, $service);
    }

    public function create(User $user): bool
    {
        if ($user->hasRole('Manager')) {
            return false;
        }

        return true;
    }

    public function update(User $user, Service $service): bool
    {
        return $this->canAccessService($user, $service);
    }

    public function delete(User $user, Service $service): bool
    {
        if ($user->hasRole('Manager')) {
            return false;
        }

        return $this->canAccessService($user, $service);
    }

    public function deleteAny(User $user): bool
    {
        if ($user->hasRole('Manager')) {
            return false;
        }

        return true;
    }

    private function canAccessService(User $user, Service $service): bool
    {
        if ($user->hasAnyRole(['Manager', 'Super Admin'])) {
            return true;
        }

        if ($user->hasRole('Service Admin')) {
            return $user->dealer_id !== null && $service->dealer_id === $user->dealer_id;
        }

        if ($user->hasRole('Mras')) {
            return $service->assigned_mras_id === $user->getKey();
        }

        return true;
    }
}
