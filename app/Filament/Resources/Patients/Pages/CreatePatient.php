<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Patients\PatientResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Patient;
use App\Services\BranchContext;

class CreatePatient extends CreateRecord
{
    protected static string $resource = PatientResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        abort_unless($user->can('create', Patient::class), 403);

        $branch = app(BranchContext::class)->current($user);

        abort_if($branch === null, 403);

        $data['organization_id'] = $branch->brand->organization_id;

        return $data;
    }
}
