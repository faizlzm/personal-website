<?php

declare(strict_types=1);
namespace App\Filament\Resources\Education\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\Education\EducationResource;

final class EditEducation extends StudioEditRecord
{
    protected static string $resource = EducationResource::class;
}
