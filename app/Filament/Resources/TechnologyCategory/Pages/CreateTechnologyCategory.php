<?php

declare(strict_types=1);
namespace App\Filament\Resources\TechnologyCategory\Pages;

use App\Filament\Support\StudioCreateRecord;
use App\Filament\Resources\TechnologyCategory\TechnologyCategoryResource;

final class CreateTechnologyCategory extends StudioCreateRecord
{
    protected static string $resource = TechnologyCategoryResource::class;
}
