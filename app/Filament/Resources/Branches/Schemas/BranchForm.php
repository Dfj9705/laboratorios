<?php

namespace App\Filament\Resources\Branches\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BranchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('brand_id')
                    ->label('Marca comercial')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('code')
                    ->label('Código')
                    ->required()
                    ->maxLength(20)
                    ->unique(ignoreRecord: true),

                TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(150),

                TextInput::make('address')
                    ->label('Dirección')
                    ->maxLength(255),

                TextInput::make('phone')
                    ->label('Teléfono')
                    ->tel()
                    ->maxLength(30)->visible(fn(): bool => auth()->user()->hasRole('super_admin')),

                TextInput::make('email')
                    ->label('Correo electrónico')
                    ->email()
                    ->maxLength(150)->visible(fn(): bool => auth()->user()->hasRole('super_admin')),

                Toggle::make('is_active')
                    ->label('Activa')
                    ->default(true)->visible(fn(): bool => auth()->user()->hasRole('super_admin')),

                CheckboxList::make('modules')
                    ->label('Módulos habilitados')
                    ->relationship('modules', 'name')
                    ->columns(2)
                    ->columnSpanFull()->visible(fn(): bool => auth()->user()->hasRole('super_admin')),
            ]);
    }
}
