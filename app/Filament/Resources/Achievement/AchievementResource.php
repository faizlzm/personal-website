<?php

declare(strict_types=1);
namespace App\Filament\Resources\Achievement;

use App\Filament\Support\StudioContentResource;
use App\Models\Achievement;

final class AchievementResource extends StudioContentResource
{
    protected static ?string $model = Achievement::class;
    protected static ?string $slug = 'achievements';
    protected static ?string $navigationLabel = 'Achievements';
    protected static string|\UnitEnum|null $navigationGroup = 'Credentials';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-trophy';
    protected static ?int $navigationSort = 20;
    protected static ?string $recordTitleAttribute = 'title';

    public static function getPages(): array
    {
        return ['index' => Pages\ListAchievement::route('/'), 'create' => Pages\CreateAchievement::route('/create'), 'edit' => Pages\EditAchievement::route('/{record}/edit')];
    }
}
