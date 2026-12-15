<?php

declare(strict_types=1);
namespace App\Filament\Resources\Experience\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\Experience\ExperienceResource;

final class ListExperience extends StudioListRecords
{
    protected static string $resource = ExperienceResource::class;
}
