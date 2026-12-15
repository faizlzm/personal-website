<?php

declare(strict_types=1);
namespace App\Filament\Resources\Certification;

use App\Filament\Support\StudioContentResource;
use App\Models\Certification;

final class CertificationResource extends StudioContentResource
{
    protected static ?string $model = Certification::class;
    protected static ?string $slug = 'certifications';
    protected static ?string $navigationLabel = 'Certifications';
    protected static string|\UnitEnum|null $navigationGroup = 'Credentials';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?int $navigationSort = 21;
    protected static ?string $recordTitleAttribute = 'title';

    public static function getPages(): array
    {
        return ['index' => Pages\ListCertification::route('/'), 'create' => Pages\CreateCertification::route('/create'), 'edit' => Pages\EditCertification::route('/{record}/edit')];
    }
}
