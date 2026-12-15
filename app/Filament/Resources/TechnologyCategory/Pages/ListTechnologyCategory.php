<?php

declare(strict_types=1);
namespace App\Filament\Resources\TechnologyCategory\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\TechnologyCategory\TechnologyCategoryResource;

final class ListTechnologyCategory extends StudioListRecords
{
    protected static string $resource = TechnologyCategoryResource::class;
}
