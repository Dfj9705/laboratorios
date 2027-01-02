<?php

namespace App\Filament\Resources\SampleTypes\Pages;

use App\Filament\Resources\SampleTypes\SampleTypeResource;
use Filament\Resources\Pages\EditRecord;

class EditSampleType extends EditRecord
{
    protected static string $resource = SampleTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['organization_id']);

        return $data;
    }
}
