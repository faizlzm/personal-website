<?php

declare(strict_types=1);
namespace App\Filament\Resources\Technology\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\Technology\TechnologyResource;

final class EditTechnology extends StudioEditRecord
{
    protected static string $resource = TechnologyResource::class;
}
