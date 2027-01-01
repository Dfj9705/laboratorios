<?php

namespace App\Filament\Resources\Patients\Tables;

use App\Enums\PatientSex;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PatientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')
                    ->label('Paciente')
                    ->searchable(['first_names', 'last_names'])
                    ->sortable(['last_names', 'first_names']),

                TextColumn::make('document_number')
                    ->label('Documento')
                    ->searchable()
                    ->placeholder('Sin documento'),

                TextColumn::make('sex')
                    ->label('Sexo'),

                TextColumn::make('birth_date')
                    ->label('Fecha de nacimiento')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('age')
                    ->label('Edad')
                    ->suffix(' años')
                    ->placeholder('Sin datos'),

                TextColumn::make('phone')
                    ->label('Teléfono')
                    ->searchable(),

                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('sex')
                    ->label('Sexo')
                    ->options(PatientSex::class),

                TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->trueLabel('Activos')
                    ->falseLabel('Inactivos'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('last_names');
    }
}
