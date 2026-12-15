<?php

declare(strict_types=1);
namespace App\Filament\Resources\Project\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\Project\ProjectResource;

final class EditProject extends StudioEditRecord
{
    protected function getHeaderActions(): array
    {
        return [\App\Filament\Support\StudioMediaActions::gallery($this->getRecord())];
    }

    protected static string $resource = ProjectResource::class;
}
