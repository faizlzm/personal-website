<?php

declare(strict_types=1);
namespace App\Filament\Resources\TechnologyCategory\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\TechnologyCategory\TechnologyCategoryResource;

final class EditTechnologyCategory extends StudioEditRecord
{
    protected static string $resource = TechnologyCategoryResource::class;
}
