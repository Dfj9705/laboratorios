<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;

class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active
            && $user->can('branches.view');
    }

    public function view(User $user, Branch $branch): bool
    {
        return $this->viewAny($user)
            && ($user->hasRole('super_admin')
                || $user->canAccessBranch($branch->id));
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user)
            && $user->hasRole('super_admin')
            && $user->can('branches.create');
    }

    public function update(User $user, Branch $branch): bool
    {
        return $this->view($user, $branch)
            && $user->can('branches.update');
    }

    public function delete(User $user, Branch $branch): bool
    {
        return false;
    }
}
