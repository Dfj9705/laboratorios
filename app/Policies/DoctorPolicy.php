<?php

namespace App\Policies;

use App\Models\Doctor;
use App\Models\User;
use App\Services\BranchContext;

class DoctorPolicy
{
    private function activeOrganizationId(User $user): ?int
    {
        $branch = app(BranchContext::class)->current($user);

        if (
            !$branch ||
            (!$branch->hasModule('laboratory') &&
                !$branch->hasModule('sanatorium'))
        ) {
            return null;
        }

        return $branch->brand->organization_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->is_active
            && $user->can('doctors.view')
            && $this->activeOrganizationId($user) !== null;
    }

    public function view(User $user, Doctor $doctor): bool
    {
        return $user->is_active
            && $user->can('doctors.view')
            && $this->activeOrganizationId($user) === $doctor->organization_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user)
            && $user->can('doctors.create');
    }

    public function update(User $user, Doctor $doctor): bool
    {
        return $this->view($user, $doctor)
            && $user->can('doctors.update');
    }

    public function delete(User $user, Doctor $doctor): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
