<?php

declare(strict_types=1);
namespace App\Filament\Resources\Achievement\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\Achievement\AchievementResource;

final class EditAchievement extends StudioEditRecord
{
    protected static string $resource = AchievementResource::class;
}
