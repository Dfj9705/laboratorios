<?php

namespace App\Filament\Resources\MeasurementUnits\Schemas;

use App\Services\BranchContext;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class MeasurementUnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->trim()
                    ->maxLength(100),

                TextInput::make('symbol')
                    ->label('Símbolo')
                    ->required()
                    ->trim()
                    ->maxLength(30)
                    ->placeholder('mg/dL')
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn(Unique $rule) =>
                            $rule->where(
                                'organization_id',
                                app(BranchContext::class)
                                    ->current(auth()->user())
                                    ?->brand->organization_id
                            ),
                    ),

                Toggle::make('is_active')
                    ->label('Activa')
                    ->default(true),
            ]);
    }
}
