<?php

namespace App\Filament\Resources\Branches\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BranchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Código')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Sucursal')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('brand.name')
                    ->label('Marca comercial')
                    ->searchable(),

                TextColumn::make('phone')
                    ->label('Teléfono'),

                IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),
                TextColumn::make('modules.name')
                    ->label('Módulos habilitados')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('brand')
                    ->label('Marca comercial')
                    ->relationship('brand', 'name'),

                SelectFilter::make('brand')
                    ->label('Marca comercial')
                    ->relationship(
                        'brand',
                        'name',
                        fn(Builder $query) => auth()->user()->hasRole('super_admin')
                            ? $query
                            : $query->whereIn(
                                'brands.id',
                                auth()->user()->accessibleBranches()->select('brand_id')
                            )
                    ),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
