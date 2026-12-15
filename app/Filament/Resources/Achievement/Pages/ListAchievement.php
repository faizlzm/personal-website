<?php

declare(strict_types=1);
namespace App\Filament\Resources\Achievement\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\Achievement\AchievementResource;

final class ListAchievement extends StudioListRecords
{
    protected static string $resource = AchievementResource::class;
}
