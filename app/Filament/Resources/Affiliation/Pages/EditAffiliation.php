<?php

declare(strict_types=1);
namespace App\Filament\Resources\Affiliation\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\Affiliation\AffiliationResource;

final class EditAffiliation extends StudioEditRecord
{
    protected static string $resource = AffiliationResource::class;
}
