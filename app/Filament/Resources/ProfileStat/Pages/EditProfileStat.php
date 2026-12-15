<?php

declare(strict_types=1);
namespace App\Filament\Resources\ProfileStat\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\ProfileStat\ProfileStatResource;

final class EditProfileStat extends StudioEditRecord
{
    protected static string $resource = ProfileStatResource::class;
}
