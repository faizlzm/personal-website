<?php

declare(strict_types=1);
namespace App\Filament\Support;

use App\Services\StudioContentService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

abstract class StudioCreateRecord extends CreateRecord
{
    protected function handleRecordCreation(array $data): Model
    {
        $resource = static::getResource();
        try {
            return app(StudioContentService::class)->create($resource::actor(), $resource::getModel(), $data);
        } catch (ValidationException $e) {
            throw StudioFormErrors::translate($e);
        }
    }
}
