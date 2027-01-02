<?php

namespace App\Filament\Resources\Doctors\Schemas;

use App\Services\BranchContext;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class DoctorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('first_names')
                    ->label('Nombres')
                    ->required()
                    ->trim()
                    ->maxLength(100),

                TextInput::make('last_names')
                    ->label('Apellidos')
                    ->required()
                    ->trim()
                    ->maxLength(100),

                TextInput::make('license_number')
                    ->label('Número de colegiado')
                    ->trim()
                    ->maxLength(30)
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

                TextInput::make('specialty')
                    ->label('Especialidad')
                    ->maxLength(100),

                TextInput::make('phone')
                    ->label('Teléfono')
                    ->tel()
                    ->maxLength(30),

                TextInput::make('email')
                    ->label('Correo electrónico')
                    ->email()
                    ->maxLength(150),

                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true),
            ]);
    }
}
