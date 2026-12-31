<?php

namespace App\Filament\Resources\Branches\Pages;

use App\Filament\Resources\Branches\BranchResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBranch extends EditRecord
{
    protected static string $resource = BranchResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (!auth()->user()->hasRole('super_admin')) {
            return \Illuminate\Support\Arr::only($data, [
                'name',
                'address',
                'phone',
                'email',
            ]);
        }

        return $data;
    }
}
