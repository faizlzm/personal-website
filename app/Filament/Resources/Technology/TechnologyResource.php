<?php

declare(strict_types=1);
namespace App\Filament\Resources\Technology;

use App\Filament\Support\StudioContentResource;
use App\Models\Technology;

final class TechnologyResource extends StudioContentResource
{
    protected static ?string $model = Technology::class;
    protected static ?string $slug = 'technologies';
    protected static ?string $navigationLabel = 'Technologies';
    protected static string|\UnitEnum|null $navigationGroup = 'Portfolio';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?int $navigationSort = 17;
    protected static ?string $recordTitleAttribute = 'name';

    public static function getPages(): array
    {
        return ['index' => Pages\ListTechnology::route('/'), 'create' => Pages\CreateTechnology::route('/create'), 'edit' => Pages\EditTechnology::route('/{record}/edit')];
    }
}
