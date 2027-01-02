<?php

namespace App\Filament\Resources\SampleTypes\Pages;

use App\Filament\Resources\SampleTypes\SampleTypeResource;
use App\Models\SampleType;
use App\Services\BranchContext;
use Filament\Resources\Pages\CreateRecord;

class CreateSampleType extends CreateRecord
{
    protected static string $resource = SampleTypeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        abort_unless($user->can('create', SampleType::class), 403);

        $branch = app(BranchContext::class)->current($user);

        abort_if($branch === null, 403);

        $data['organization_id'] = $branch->brand->organization_id;

        return $data;
    }
}
