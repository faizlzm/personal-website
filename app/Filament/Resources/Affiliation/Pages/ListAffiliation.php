<?php

declare(strict_types=1);
namespace App\Filament\Resources\Affiliation\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\Affiliation\AffiliationResource;

final class ListAffiliation extends StudioListRecords
{
    protected static string $resource = AffiliationResource::class;
}
