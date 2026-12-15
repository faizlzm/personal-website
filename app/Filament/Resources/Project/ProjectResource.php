<?php

declare(strict_types=1);
namespace App\Filament\Resources\Project;

use App\Filament\Support\StudioContentResource;
use App\Models\Project;

final class ProjectResource extends StudioContentResource
{
    protected static ?string $model = Project::class;
    protected static ?string $slug = 'projects';
    protected static ?string $navigationLabel = 'Projects';
    protected static string|\UnitEnum|null $navigationGroup = 'Portfolio';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-folder';
    protected static ?int $navigationSort = 13;
    protected static ?string $recordTitleAttribute = 'title';

    public static function getPages(): array
    {
        return ['index' => Pages\ListProject::route('/'), 'create' => Pages\CreateProject::route('/create'), 'edit' => Pages\EditProject::route('/{record}/edit')];
    }
}
