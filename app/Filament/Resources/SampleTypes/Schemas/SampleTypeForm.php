<?php

namespace App\Filament\Resources\SampleTypes\Schemas;

use App\Services\BranchContext;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class SampleTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->trim()
                    ->maxLength(100)
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where(
                            'organization_id',
                            app(BranchContext::class)
                                ->current(auth()->user())
                                ?->brand->organization_id
                        ),
                    ),

                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true),

                Textarea::make('description')
                    ->label('Descripción')
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }
}
