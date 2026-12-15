<?php

declare(strict_types=1);
namespace App\Filament\Resources\ProjectCategory\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\ProjectCategory\ProjectCategoryResource;

final class EditProjectCategory extends StudioEditRecord
{
    protected static string $resource = ProjectCategoryResource::class;
}
