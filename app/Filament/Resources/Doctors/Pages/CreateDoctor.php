<?php

namespace App\Filament\Resources\Doctors\Pages;

use App\Filament\Resources\Doctors\DoctorResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Doctor;
use App\Services\BranchContext;

class CreateDoctor extends CreateRecord
{
    protected static string $resource = DoctorResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        abort_unless($user->can('create', Doctor::class), 403);

        $branch = app(BranchContext::class)->current($user);

        abort_if($branch === null, 403);

        $data['organization_id'] = $branch->brand->organization_id;

        return $data;
    }
}
