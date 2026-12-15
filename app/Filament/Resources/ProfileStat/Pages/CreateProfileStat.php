<?php

declare(strict_types=1);
namespace App\Filament\Resources\ProfileStat\Pages;

use App\Filament\Support\StudioCreateRecord;
use App\Filament\Resources\ProfileStat\ProfileStatResource;

final class CreateProfileStat extends StudioCreateRecord
{
    protected static string $resource = ProfileStatResource::class;
}
