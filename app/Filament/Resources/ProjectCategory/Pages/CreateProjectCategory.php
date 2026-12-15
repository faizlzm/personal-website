<?php

declare(strict_types=1);
namespace App\Filament\Resources\ProjectCategory\Pages;

use App\Filament\Support\StudioCreateRecord;
use App\Filament\Resources\ProjectCategory\ProjectCategoryResource;

final class CreateProjectCategory extends StudioCreateRecord
{
    protected static string $resource = ProjectCategoryResource::class;
}
