<?php

namespace App\Filament\Resources\MeasurementUnits;

use App\Filament\Resources\MeasurementUnits\Pages\CreateMeasurementUnit;
use App\Filament\Resources\MeasurementUnits\Pages\EditMeasurementUnit;
use App\Filament\Resources\MeasurementUnits\Pages\ListMeasurementUnits;
use App\Filament\Resources\MeasurementUnits\Schemas\MeasurementUnitForm;
use App\Filament\Resources\MeasurementUnits\Tables\MeasurementUnitsTable;
use App\Models\MeasurementUnit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Services\BranchContext;
use Illuminate\Database\Eloquent\Builder;

class MeasurementUnitResource extends Resource
{
    protected static ?string $model = MeasurementUnit::class;

    protected static ?string $recordTitleAttribute = 'symbol';

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedScale;

    protected static ?string $modelLabel = 'Unidad de medida';

    protected static ?string $pluralModelLabel = 'Unidades de medida';

    protected static string|\UnitEnum|null $navigationGroup = 'Laboratorio';

    protected static ?int $navigationSort = 3;

    protected static bool $isGloballySearchable = false;
    public static function form(Schema $schema): Schema
    {
        return MeasurementUnitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MeasurementUnitsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMeasurementUnits::route('/'),
            'create' => CreateMeasurementUnit::route('/create'),
            'edit' => EditMeasurementUnit::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (!$user || !$user->can('viewAny', MeasurementUnit::class)) {
            return $query->whereRaw('1 = 0');
        }

        $branch = app(BranchContext::class)->current($user);

        return $query->where(
            'organization_id',
            $branch->brand->organization_id
        );
    }
}
