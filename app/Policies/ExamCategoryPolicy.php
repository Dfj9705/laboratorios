<?php

namespace App\Policies;

use App\Models\ExamCategory;
use App\Models\User;
use App\Services\BranchContext;

class ExamCategoryPolicy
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
            && $user->can('exam_categories.view')
            && $this->activeOrganizationId($user) !== null;
    }

    public function view(User $user, ExamCategory $category): bool
    {
        return $user->is_active
            && $user->can('exam_categories.view')
            && $this->activeOrganizationId($user) === $category->organization_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user)
            && $user->can('exam_categories.create');
    }

    public function update(User $user, ExamCategory $category): bool
    {
        return $this->view($user, $category)
            && $user->can('exam_categories.update');
    }

    public function delete(User $user, ExamCategory $category): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
