<?php

namespace App\Policies;

use App\Models\CatalogImage;
use App\Models\User;

final class CatalogImagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function view(User $user, CatalogImage $image): bool
    {
        return $user->is_platform_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function update(User $user, CatalogImage $image): bool
    {
        return $user->is_platform_admin;
    }

    public function delete(User $user, CatalogImage $image): bool
    {
        return $user->is_platform_admin;
    }

    public function restore(User $user, CatalogImage $image): bool
    {
        return $user->is_platform_admin;
    }

    public function forceDelete(User $user, CatalogImage $image): bool
    {
        return $user->is_platform_admin;
    }
}
