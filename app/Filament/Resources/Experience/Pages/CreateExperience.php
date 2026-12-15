<?php

declare(strict_types=1);
namespace App\Filament\Resources\Experience\Pages;

use App\Filament\Support\StudioCreateRecord;
use App\Filament\Resources\Experience\ExperienceResource;

final class CreateExperience extends StudioCreateRecord
{
    protected static string $resource = ExperienceResource::class;
}
