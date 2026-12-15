<?php

declare(strict_types=1);
namespace App\Filament\Resources\Activity\Pages;
use App\Filament\Resources\Activity\ActivityLogResource;
use Filament\Resources\Pages\ListRecords;
final class ListActivity extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;
}
