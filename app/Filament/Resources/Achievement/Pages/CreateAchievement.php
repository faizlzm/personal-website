<?php

declare(strict_types=1);
namespace App\Filament\Resources\Achievement\Pages;

use App\Filament\Support\StudioCreateRecord;
use App\Filament\Resources\Achievement\AchievementResource;

final class CreateAchievement extends StudioCreateRecord
{
    protected static string $resource = AchievementResource::class;
}
