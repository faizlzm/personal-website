<?php

declare(strict_types=1);
namespace App\Filament\Resources\Section\Pages;
use App\Filament\Resources\Section\SectionResource;
use Filament\Resources\Pages\ListRecords;
final class ListSections extends ListRecords
{
    protected static string $resource=SectionResource::class;
    public function getSubheading(): ?string { return 'Control section order and visibility. Home always stays first and visible; use Profile to edit its text. No sections can be created or deleted.'; }
}
