<?php

declare(strict_types=1);
namespace App\Filament\Resources\Education\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\Education\EducationResource;

final class ListEducation extends StudioListRecords
{
    protected static string $resource = EducationResource::class;
}
