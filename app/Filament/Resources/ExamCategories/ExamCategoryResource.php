<?php

namespace App\Filament\Resources\ExamCategories;

use App\Filament\Resources\ExamCategories\Pages\CreateExamCategory;
use App\Filament\Resources\ExamCategories\Pages\EditExamCategory;
use App\Filament\Resources\ExamCategories\Pages\ListExamCategories;
use App\Filament\Resources\ExamCategories\Schemas\ExamCategoryForm;
use App\Filament\Resources\ExamCategories\Tables\ExamCategoriesTable;
use App\Models\ExamCategory;
use App\Services\BranchContext;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExamCategoryResource extends Resource
{
    protected static ?string $model = ExamCategory::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedRectangleStack;

    protected static ?string $modelLabel = 'Categoría de examen';

    protected static ?string $pluralModelLabel = 'Categorías de exámenes';

    protected static string|\UnitEnum|null $navigationGroup = 'Laboratorio';

    protected static ?int $navigationSort = 1;

    protected static bool $isGloballySearchable = false;

    public static function form(Schema $schema): Schema
    {
        return ExamCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExamCategoriesTable::configure($table);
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
            'index' => ListExamCategories::route('/'),
            'create' => CreateExamCategory::route('/create'),
            'edit' => EditExamCategory::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user || ! $user->can('viewAny', ExamCategory::class)) {
            return $query->whereRaw('1 = 0');
        }

        $branch = app(BranchContext::class)->current($user);

        return $query->where(
            'organization_id',
            $branch->brand->organization_id
        );
    }
}
