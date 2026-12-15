<?php

declare(strict_types=1);
namespace App\Filament\Resources\ProjectCategory\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\ProjectCategory\ProjectCategoryResource;

final class ListProjectCategory extends StudioListRecords
{
    protected static string $resource = ProjectCategoryResource::class;
}
