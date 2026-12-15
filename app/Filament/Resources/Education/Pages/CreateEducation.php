<?php

declare(strict_types=1);
namespace App\Filament\Resources\Education\Pages;

use App\Filament\Support\StudioCreateRecord;
use App\Filament\Resources\Education\EducationResource;

final class CreateEducation extends StudioCreateRecord
{
    protected static string $resource = EducationResource::class;
}
