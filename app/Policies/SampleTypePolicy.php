<?php

namespace App\Policies;

use App\Models\SampleType;
use App\Models\User;
use App\Services\BranchContext;

class SampleTypePolicy
{
    private function activeOrganizationId(User $user): ?int
    {
        $branch = app(BranchContext::class)->current($user);

        if (! $branch || ! $branch->hasModule('laboratory')) {
            return null;
        }

        return $branch->brand->organization_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->is_active
            && $user->can('sample_types.view')
            && $this->activeOrganizationId($user) !== null;
    }

    public function view(User $user, SampleType $sampleType): bool
    {
        return $user->is_active
            && $user->can('sample_types.view')
            && $this->activeOrganizationId($user) === $sampleType->organization_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user)
            && $user->can('sample_types.create');
    }

    public function update(User $user, SampleType $sampleType): bool
    {
        return $this->view($user, $sampleType)
            && $user->can('sample_types.update');
    }

    public function delete(User $user, SampleType $sampleType): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
