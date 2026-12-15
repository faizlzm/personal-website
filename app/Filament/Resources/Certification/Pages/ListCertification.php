<?php

declare(strict_types=1);
namespace App\Filament\Resources\Certification\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\Certification\CertificationResource;

final class ListCertification extends StudioListRecords
{
    protected static string $resource = CertificationResource::class;
}
