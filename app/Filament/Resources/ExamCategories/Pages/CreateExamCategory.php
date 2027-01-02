<?php

namespace App\Filament\Resources\ExamCategories\Pages;

use App\Filament\Resources\ExamCategories\ExamCategoryResource;
use App\Models\ExamCategory;
use App\Services\BranchContext;
use Filament\Resources\Pages\CreateRecord;

class CreateExamCategory extends CreateRecord
{
    protected static string $resource = ExamCategoryResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        abort_unless($user->can('create', ExamCategory::class), 403);

        $branch = app(BranchContext::class)->current($user);

        abort_if($branch === null, 403);

        $data['organization_id'] = $branch->brand->organization_id;

        return $data;
    }
}
