<?php

declare(strict_types=1);
namespace App\Filament\Resources\ProfileStat;

use App\Filament\Support\StudioContentResource;
use App\Models\ProfileStat;

final class ProfileStatResource extends StudioContentResource
{
    protected static ?string $model = ProfileStat::class;
    protected static ?string $slug = 'profile-statistics';
    protected static ?string $navigationLabel = 'Profile statistics';
    protected static string|\UnitEnum|null $navigationGroup = 'Personal content';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?int $navigationSort = 11;
    protected static ?string $recordTitleAttribute = 'label';

    public static function getPages(): array
    {
        return ['index' => Pages\ListProfileStat::route('/'), 'create' => Pages\CreateProfileStat::route('/create'), 'edit' => Pages\EditProfileStat::route('/{record}/edit')];
    }
}
