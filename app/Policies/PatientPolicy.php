<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;
use App\Services\BranchContext;

class PatientPolicy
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
            && $user->can('patients.view')
            && $this->activeOrganizationId($user) !== null;
    }

    public function view(User $user, Patient $patient): bool
    {
        return $user->is_active
            && $user->can('patients.view')
            && $this->activeOrganizationId($user) === $patient->organization_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user)
            && $user->can('patients.create');
    }

    public function update(User $user, Patient $patient): bool
    {
        return $this->view($user, $patient)
            && $user->can('patients.update');
    }

    public function delete(User $user, Patient $patient): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
