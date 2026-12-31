<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active
            && $user->can('organizations.view');
    }

    public function view(User $user, Organization $organization): bool
    {
        return $this->viewAny($user)
            && ($user->hasRole('super_admin')
                || $user->accessibleBranches()
                    ->whereHas(
                        'brand',
                        fn($query) =>
                            $query->where('organization_id', $organization->id)
                    )
                    ->exists());
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user)
            && $user->hasRole('super_admin')
            && $user->can('organizations.create');
    }

    public function update(User $user, Organization $organization): bool
    {
        return $this->view($user, $organization)
            && $user->hasRole('super_admin')
            && $user->can('organizations.update');
    }

    public function delete(User $user, Organization $organization): bool
    {
        return false;
    }
}
