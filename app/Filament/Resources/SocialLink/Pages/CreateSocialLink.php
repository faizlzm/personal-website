<?php

declare(strict_types=1);
namespace App\Filament\Resources\SocialLink\Pages;

use App\Filament\Support\StudioCreateRecord;
use App\Filament\Resources\SocialLink\SocialLinkResource;

final class CreateSocialLink extends StudioCreateRecord
{
    protected static string $resource = SocialLinkResource::class;
}
