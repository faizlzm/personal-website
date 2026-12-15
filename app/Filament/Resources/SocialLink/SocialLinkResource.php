<?php

declare(strict_types=1);
namespace App\Filament\Resources\SocialLink;

use App\Filament\Support\StudioContentResource;
use App\Models\SocialLink;

final class SocialLinkResource extends StudioContentResource
{
    protected static ?string $model = SocialLink::class;
    protected static ?string $slug = 'social-links';
    protected static ?string $navigationLabel = 'Social links';
    protected static string|\UnitEnum|null $navigationGroup = 'Personal content';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';
    protected static ?int $navigationSort = 12;
    protected static ?string $recordTitleAttribute = 'platform';

    public static function getPages(): array
    {
        return ['index' => Pages\ListSocialLink::route('/'), 'create' => Pages\CreateSocialLink::route('/create'), 'edit' => Pages\EditSocialLink::route('/{record}/edit')];
    }
}
