<?php

declare(strict_types=1);
namespace App\Filament\Resources\Resume\Pages;
use App\Filament\Resources\Resume\ResumeResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
final class ListResumes extends ListRecords
{
    protected static string $resource=ResumeResource::class;
    protected function getHeaderActions(): array { return [Action::make('create')->label('New CV version')->icon('heroicon-o-plus')->url(fn()=>ResumeResource::getUrl('create'))]; }
    public function getSubheading(): ?string { return 'Only the active CV is available at the public download endpoint. Do not reuse private CV PDFs in other public content.'; }
}
