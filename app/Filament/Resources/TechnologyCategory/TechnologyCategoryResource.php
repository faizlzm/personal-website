<?php

declare(strict_types=1);
namespace App\Filament\Resources\TechnologyCategory;

use App\Filament\Support\StudioContentResource;
use App\Models\TechnologyCategory;

final class TechnologyCategoryResource extends StudioContentResource
{
    protected static ?string $model = TechnologyCategory::class;
    protected static ?string $slug = 'technology-categories';
    protected static ?string $navigationLabel = 'Technology categories';
    protected static string|\UnitEnum|null $navigationGroup = 'Portfolio';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static ?int $navigationSort = 18;
    protected static ?string $recordTitleAttribute = 'name';

    public static function getPages(): array
    {
        return ['index' => Pages\ListTechnologyCategory::route('/'), 'create' => Pages\CreateTechnologyCategory::route('/create'), 'edit' => Pages\EditTechnologyCategory::route('/{record}/edit')];
    }
}
