<?php

declare(strict_types=1);
namespace App\Filament\Resources\Profile;

use App\Filament\Support\StudioContentResource;
use App\Models\Profile;

final class ProfileResource extends StudioContentResource
{
    protected static ?string $model = Profile::class;
    protected static ?string $slug = 'profile';
    protected static ?string $navigationLabel = 'Profile';
    protected static string|\UnitEnum|null $navigationGroup = 'Personal content';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user';
    protected static ?int $navigationSort = 10;
    protected static ?string $recordTitleAttribute = 'full_name';

    public static function getPages(): array
    {
        return ['index' => Pages\ListProfile::route('/'), 'edit' => Pages\EditProfile::route('/{record}/edit')];
    }
}
