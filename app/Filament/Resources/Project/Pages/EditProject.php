<?php

declare(strict_types=1);
namespace App\Filament\Resources\Project\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\Project\ProjectResource;

final class EditProject extends StudioEditRecord
{
    protected static string $resource = ProjectResource::class;
}
