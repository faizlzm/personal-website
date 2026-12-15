<?php

declare(strict_types=1);
namespace App\Filament\Resources\Certification\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\Certification\CertificationResource;

final class EditCertification extends StudioEditRecord
{
    protected static string $resource = CertificationResource::class;
}
