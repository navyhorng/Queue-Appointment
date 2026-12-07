<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

class ServicePolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Service $service): bool
    {
        return $service->is_active || ($user?->isOwner() ?? false);
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, Service $service): bool
    {
        return $user->isOwner();
    }

    public function updateStatus(User $user, Service $service): bool
    {
        return $user->isOwner();
    }
}
