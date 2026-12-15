<?php

declare(strict_types=1);
namespace App\Filament\Resources\Experience;

use App\Filament\Support\StudioContentResource;
use App\Models\Experience;

final class ExperienceResource extends StudioContentResource
{
    protected static ?string $model = Experience::class;
    protected static ?string $slug = 'experiences';
    protected static ?string $navigationLabel = 'Experiences';
    protected static string|\UnitEnum|null $navigationGroup = 'Portfolio';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';
    protected static ?int $navigationSort = 15;
    protected static ?string $recordTitleAttribute = 'position';

    public static function getPages(): array
    {
        return ['index' => Pages\ListExperience::route('/'), 'create' => Pages\CreateExperience::route('/create'), 'edit' => Pages\EditExperience::route('/{record}/edit')];
    }
}
