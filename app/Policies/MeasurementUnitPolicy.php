<?php

namespace App\Policies;

use App\Models\MeasurementUnit;
use App\Models\User;
use App\Services\BranchContext;

class MeasurementUnitPolicy
{
    private function activeOrganizationId(User $user): ?int
    {
        $branch = app(BranchContext::class)->current($user);

        if (!$branch || !$branch->hasModule('laboratory')) {
            return null;
        }

        return $branch->brand->organization_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->is_active
            && $user->can('measurement_units.view')
            && $this->activeOrganizationId($user) !== null;
    }

    public function view(User $user, MeasurementUnit $measurementUnit): bool
    {
        return $user->is_active
            && $user->can('measurement_units.view')
            && $this->activeOrganizationId($user) === $measurementUnit->organization_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user)
            && $user->can('measurement_units.create');
    }

    public function update(User $user, MeasurementUnit $measurementUnit): bool
    {
        return $this->view($user, $measurementUnit)
            && $user->can('measurement_units.update');
    }

    public function delete(User $user, MeasurementUnit $measurementUnit): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
