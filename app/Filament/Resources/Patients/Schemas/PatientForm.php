<?php

namespace App\Filament\Resources\Patients\Schemas;

use App\Enums\DocumentType;
use App\Enums\PatientSex;
use App\Services\BranchContext;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;
use App\Filament\Resources\Patients\PatientResource;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;

class PatientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('first_names')
                    ->label('Nombres')
                    ->required()
                    ->trim()
                    ->live(onBlur: true)
                    ->maxLength(100),

                TextInput::make('last_names')
                    ->label('Apellidos')
                    ->required()
                    ->trim()
                    ->live(onBlur: true)
                    ->maxLength(100),

                Select::make('document_type')
                    ->label('Tipo de documento')
                    ->options(DocumentType::class)
                    ->requiredWith('document_number')
                    ->live(),

                TextInput::make('document_number')
                    ->label('Número de documento')
                    ->maxLength(30)
                    ->requiredWith('document_type')
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn(Unique $rule, Get $get) =>
                            $rule
                                ->where(
                                    'organization_id',
                                    app(BranchContext::class)
                                        ->current(auth()->user())
                                        ?->brand->organization_id
                                )
                                ->where(
                                    'document_type',
                                    $get('document_type')
                                ),
                    ),

                DatePicker::make('birth_date')
                    ->label('Fecha de nacimiento')
                    ->maxDate(now())
                    ->live()
                    ->hint(
                        fn(Get $get, ?Patient $record): ?string =>
                            self::duplicateWarning($get, $record)
                    )
                    ->hintColor('warning'),

                Select::make('sex')
                    ->label('Sexo')
                    ->options(PatientSex::class),

                TextInput::make('phone')
                    ->label('Teléfono')
                    ->tel()
                    ->maxLength(30),

                TextInput::make('email')
                    ->label('Correo electrónico')
                    ->email()
                    ->maxLength(150),

                TextInput::make('address')
                    ->label('Dirección')
                    ->maxLength(255)
                    ->columnSpanFull(),

                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true),
            ]);
    }

    private static function duplicateWarning(
        Get $get,
        ?Patient $record
    ): ?string {
        $firstNames = trim($get('first_names') ?? '');
        $lastNames = trim($get('last_names') ?? '');
        $birthDate = $get('birth_date');

        if (blank($firstNames) || blank($lastNames)) {
            return null;
        }

        $query = PatientResource::getEloquentQuery()
            ->whereRaw('LOWER(first_names) = ?', [
                mb_strtolower($firstNames),
            ])
            ->whereRaw('LOWER(last_names) = ?', [
                mb_strtolower($lastNames),
            ]);

        if ($record?->exists) {
            $query->whereKeyNot($record->id);
        }

        if (filled($birthDate)) {
            $query->where(function (Builder $query) use ($birthDate) {
                $query->whereDate('birth_date', $birthDate)
                    ->orWhereNull('birth_date');
            });
        }

        return $query->exists()
            ? 'Posible paciente duplicado. Verifique el registro existente.'
            : null;
    }
}
