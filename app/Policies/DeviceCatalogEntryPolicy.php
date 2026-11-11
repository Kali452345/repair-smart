<?php

namespace App\Policies;

use App\Models\DeviceCatalogEntry;
use App\Models\User;

final class DeviceCatalogEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function view(User $user, DeviceCatalogEntry $entry): bool
    {
        return $user->is_platform_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function update(User $user, DeviceCatalogEntry $entry): bool
    {
        return $user->is_platform_admin;
    }

    public function delete(User $user, DeviceCatalogEntry $entry): bool
    {
        return $user->is_platform_admin;
    }

    public function restore(User $user, DeviceCatalogEntry $entry): bool
    {
        return $user->is_platform_admin;
    }

    public function forceDelete(User $user, DeviceCatalogEntry $entry): bool
    {
        return $user->is_platform_admin;
    }
}
