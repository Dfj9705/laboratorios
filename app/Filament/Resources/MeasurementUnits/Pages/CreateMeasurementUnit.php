<?php

namespace App\Filament\Resources\MeasurementUnits\Pages;

use App\Filament\Resources\MeasurementUnits\MeasurementUnitResource;
use App\Models\MeasurementUnit;
use App\Services\BranchContext;
use Filament\Resources\Pages\CreateRecord;

class CreateMeasurementUnit extends CreateRecord
{
    protected static string $resource = MeasurementUnitResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        abort_unless($user->can('create', MeasurementUnit::class), 403);

        $branch = app(BranchContext::class)->current($user);

        abort_if($branch === null, 403);

        $data['organization_id'] = $branch->brand->organization_id;

        return $data;
    }
}
