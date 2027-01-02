<?php

namespace App\Filament\Resources\SampleTypes;

use App\Filament\Resources\SampleTypes\Pages\CreateSampleType;
use App\Filament\Resources\SampleTypes\Pages\EditSampleType;
use App\Filament\Resources\SampleTypes\Pages\ListSampleTypes;
use App\Filament\Resources\SampleTypes\Schemas\SampleTypeForm;
use App\Filament\Resources\SampleTypes\Tables\SampleTypesTable;
use App\Models\SampleType;
use App\Services\BranchContext;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SampleTypeResource extends Resource
{
    protected static ?string $model = SampleType::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedBeaker;

    protected static ?string $modelLabel = 'Tipo de muestra';

    protected static ?string $pluralModelLabel = 'Tipos de muestras';

    protected static string|\UnitEnum|null $navigationGroup = 'Laboratorio';

    protected static ?int $navigationSort = 2;

    protected static bool $isGloballySearchable = false;

    public static function form(Schema $schema): Schema
    {
        return SampleTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SampleTypesTable::configure($table);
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
            'index' => ListSampleTypes::route('/'),
            'create' => CreateSampleType::route('/create'),
            'edit' => EditSampleType::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user || ! $user->can('viewAny', SampleType::class)) {
            return $query->whereRaw('1 = 0');
        }

        $branch = app(BranchContext::class)->current($user);

        return $query->where(
            'organization_id',
            $branch->brand->organization_id
        );
    }
}
