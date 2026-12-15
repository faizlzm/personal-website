<?php

declare(strict_types=1);
namespace App\Filament\Resources\Education;

use App\Filament\Support\StudioContentResource;
use App\Models\Education;

final class EducationResource extends StudioContentResource
{
    protected static ?string $model = Education::class;
    protected static ?string $slug = 'education';
    protected static ?string $navigationLabel = 'Education';
    protected static string|\UnitEnum|null $navigationGroup = 'Credentials';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?int $navigationSort = 19;
    protected static ?string $recordTitleAttribute = 'institution';

    public static function getPages(): array
    {
        return ['index' => Pages\ListEducation::route('/'), 'create' => Pages\CreateEducation::route('/create'), 'edit' => Pages\EditEducation::route('/{record}/edit')];
    }
}
