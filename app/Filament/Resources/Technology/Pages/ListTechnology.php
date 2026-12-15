<?php

declare(strict_types=1);
namespace App\Filament\Resources\Technology\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\Technology\TechnologyResource;

final class ListTechnology extends StudioListRecords
{
    protected static string $resource = TechnologyResource::class;
}
