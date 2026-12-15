<?php

declare(strict_types=1);
namespace App\Filament\Resources\SocialLink\Pages;

use App\Filament\Support\StudioListRecords;
use App\Filament\Resources\SocialLink\SocialLinkResource;

final class ListSocialLink extends StudioListRecords
{
    protected static string $resource = SocialLinkResource::class;
}
