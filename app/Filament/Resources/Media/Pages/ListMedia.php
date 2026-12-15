<?php

declare(strict_types=1);
namespace App\Filament\Resources\Media\Pages;
use App\Filament\Resources\Media\MediaResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
final class ListMedia extends ListRecords
{
    protected static string $resource=MediaResource::class;
    protected function getHeaderActions(): array { return [Action::make('upload')->label('Upload media')->icon('heroicon-o-arrow-up-tray')->url(fn()=>MediaResource::getUrl('create'))]; }
    public function getSubheading(): ?string { return 'Upload once and select files in content editors. PDF files are downloaded, not rendered inline.'; }
}
