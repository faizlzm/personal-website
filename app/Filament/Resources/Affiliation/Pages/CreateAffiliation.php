<?php

declare(strict_types=1);
namespace App\Filament\Resources\Affiliation\Pages;

use App\Filament\Support\StudioCreateRecord;
use App\Filament\Resources\Affiliation\AffiliationResource;

final class CreateAffiliation extends StudioCreateRecord
{
    protected static string $resource = AffiliationResource::class;
}
