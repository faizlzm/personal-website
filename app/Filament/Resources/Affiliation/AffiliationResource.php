<?php

declare(strict_types=1);
namespace App\Filament\Resources\Affiliation;

use App\Filament\Support\StudioContentResource;
use App\Models\Affiliation;

final class AffiliationResource extends StudioContentResource
{
    protected static ?string $model = Affiliation::class;
    protected static ?string $slug = 'affiliations';
    protected static ?string $navigationLabel = 'Affiliations';
    protected static string|\UnitEnum|null $navigationGroup = 'Portfolio';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office';
    protected static ?int $navigationSort = 16;
    protected static ?string $recordTitleAttribute = 'name';

    public static function getPages(): array
    {
        return ['index' => Pages\ListAffiliation::route('/'), 'create' => Pages\CreateAffiliation::route('/create'), 'edit' => Pages\EditAffiliation::route('/{record}/edit')];
    }
}
