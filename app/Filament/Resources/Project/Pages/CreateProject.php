<?php

declare(strict_types=1);
namespace App\Filament\Resources\Project\Pages;

use App\Filament\Support\StudioCreateRecord;
use App\Filament\Resources\Project\ProjectResource;

final class CreateProject extends StudioCreateRecord
{
    protected static string $resource = ProjectResource::class;
}
