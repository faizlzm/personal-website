<?php

declare(strict_types=1);
namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

abstract class StudioListRecords extends ListRecords
{
    protected function getHeaderActions(): array
    {
        return static::getResource()::definition()['create'] ? [Action::make('create')->label('New record')->icon('heroicon-o-plus')->url(fn()=>static::getResource()::getUrl('create'))] : [];
    }

    public function getSubheading(): ?string
    {
        return static::getResource()::definition()['publish']
            ? 'New records are drafts. Save edits to published records to update them live; unpublish first to edit privately. Publish and unpublish from the table.'
            : 'Changes to visible content take effect on the public website after saving.';
    }
}
