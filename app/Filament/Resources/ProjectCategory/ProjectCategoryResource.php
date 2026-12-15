<?php

declare(strict_types=1);
namespace App\Filament\Resources\ProjectCategory;

use App\Filament\Support\StudioContentResource;
use App\Models\ProjectCategory;

final class ProjectCategoryResource extends StudioContentResource
{
    protected static ?string $model = ProjectCategory::class;
    protected static ?string $slug = 'project-categories';
    protected static ?string $navigationLabel = 'Project categories';
    protected static string|\UnitEnum|null $navigationGroup = 'Portfolio';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static ?int $navigationSort = 14;
    protected static ?string $recordTitleAttribute = 'name';

    public static function getPages(): array
    {
        return ['index' => Pages\ListProjectCategory::route('/'), 'create' => Pages\CreateProjectCategory::route('/create'), 'edit' => Pages\EditProjectCategory::route('/{record}/edit')];
    }
}
