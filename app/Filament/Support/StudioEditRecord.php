<?php

declare(strict_types=1);
namespace App\Filament\Support;

use App\Models\Project;
use App\Services\{StudioContentService, StudioContentDefinition};
use App\Enums\PublicationStatus;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

abstract class StudioEditRecord extends EditRecord
{
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        if ($record instanceof Project) $data['technology_ids'] = $record->technologies()->pluck('technologies.id')->all();
        foreach (['start_on','end_on','awarded_on','issued_on','expires_on'] as $key) {
            if ($record->isFillable($key)) $data[$key] = $record->{$key}?->format('Y-m-d');
        }
        return array_intersect_key($data, array_flip(array_column(StudioContentDefinition::fields($record::class),0)));
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $resource = static::getResource();
        try {
            app(StudioContentService::class)->update($resource::actor(),$record,$data);
            // Keep the page's original Eloquent instance synchronized for subsequent saves.
            return $record->refresh();
        } catch (ValidationException $e) {
            throw StudioFormErrors::translate($e);
        }
    }

    public function getSubheading(): ?string
    {
        return static::getResource()::definition()['publish']
            ? ($this->getRecord()->status === PublicationStatus::Published ? 'Published record: saving changes updates the public content. Unpublish first to edit privately.' : 'Draft record: saving does not publish it. Publish from the list when ready.')
            : 'Saving changes updates the public content when visible.';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
