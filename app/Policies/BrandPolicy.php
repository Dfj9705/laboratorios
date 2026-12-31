<?php

namespace App\Policies;

use App\Models\Brand;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BrandPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active
            && $user->can('brands.view');
    }

    public function view(User $user, Brand $brand): bool
    {
        return $this->viewAny($user)
            && ($user->hasRole('super_admin')
                || $user->accessibleBranches()
                    ->where('brand_id', $brand->id)
                    ->exists());
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user)
            && $user->hasRole('super_admin')
            && $user->can('brands.create');
    }

    public function update(User $user, Brand $brand): bool
    {
        return $this->view($user, $brand)
            && $user->hasRole('super_admin')
            && $user->can('brands.update');
    }

    public function delete(User $user, Brand $brand): bool
    {
        return false;
    }
}
