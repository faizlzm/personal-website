<?php

declare(strict_types=1);
namespace App\Filament\Resources\Profile\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\Profile\ProfileResource;

final class EditProfile extends StudioEditRecord
{
    protected static string $resource = ProfileResource::class;
}
