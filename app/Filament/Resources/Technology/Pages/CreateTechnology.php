<?php

declare(strict_types=1);
namespace App\Filament\Resources\Technology\Pages;

use App\Filament\Support\StudioCreateRecord;
use App\Filament\Resources\Technology\TechnologyResource;

final class CreateTechnology extends StudioCreateRecord
{
    protected static string $resource = TechnologyResource::class;
}
