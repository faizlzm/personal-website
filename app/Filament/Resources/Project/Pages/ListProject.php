<?php

declare(strict_types=1);
namespace App\Filament\Resources\Project\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\Project\ProjectResource;

final class ListProject extends StudioListRecords
{
    protected static string $resource = ProjectResource::class;
}
