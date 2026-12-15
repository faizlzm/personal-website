<?php

declare(strict_types=1);
namespace App\Filament\Resources\SiteSetting\Pages;
use App\Filament\Resources\SiteSetting\SiteSettingResource;
use Filament\Resources\Pages\ListRecords;
final class ListSiteSettings extends ListRecords
{
    protected static string $resource=SiteSettingResource::class;
    public function getSubheading(): ?string { return 'Manage the public website identity, theme and metadata. The Studio theme is independent.'; }
}
