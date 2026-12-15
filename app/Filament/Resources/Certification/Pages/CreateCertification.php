<?php

declare(strict_types=1);
namespace App\Filament\Resources\Certification\Pages;

use App\Filament\Support\StudioCreateRecord;
use App\Filament\Resources\Certification\CertificationResource;

final class CreateCertification extends StudioCreateRecord
{
    protected static string $resource = CertificationResource::class;
}
