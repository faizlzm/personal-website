<?php

declare(strict_types=1);
namespace App\Filament\Resources\Experience\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\Experience\ExperienceResource;

final class EditExperience extends StudioEditRecord
{
    protected static string $resource = ExperienceResource::class;
}
