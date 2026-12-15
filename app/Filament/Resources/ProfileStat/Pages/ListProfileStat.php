<?php

declare(strict_types=1);
namespace App\Filament\Resources\ProfileStat\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\ProfileStat\ProfileStatResource;

final class ListProfileStat extends StudioListRecords
{
    protected static string $resource = ProfileStatResource::class;
}
