<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active
            && $user->hasRole('super_admin')
            && $user->can('users.view');
    }

    public function view(User $user, User $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user)
            && $user->can('users.create');
    }

    public function update(User $user, User $model): bool
    {
        return $this->view($user, $model)
            && $user->can('users.update');
    }

    public function assignRoles(User $user): bool
    {
        return $this->viewAny($user)
            && $user->can('users.assign_roles');
    }

    public function assignBranches(User $user): bool
    {
        return $this->viewAny($user)
            && $user->can('users.assign_branches');
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
