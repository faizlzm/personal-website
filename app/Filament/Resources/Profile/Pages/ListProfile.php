<?php

declare(strict_types=1);
namespace App\Filament\Resources\Profile\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\Profile\ProfileResource;

final class ListProfile extends StudioListRecords
{
    protected static string $resource = ProfileResource::class;
}
