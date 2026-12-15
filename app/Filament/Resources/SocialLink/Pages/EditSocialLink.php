<?php

declare(strict_types=1);
namespace App\Filament\Resources\SocialLink\Pages;

use App\Filament\Support\StudioEditRecord;
use App\Filament\Resources\SocialLink\SocialLinkResource;

final class EditSocialLink extends StudioEditRecord
{
    protected static string $resource = SocialLinkResource::class;
}
