<?php

declare(strict_types=1);
namespace App\Filament\Resources\Media\Pages;
use App\Filament\Resources\Media\MediaResource;
use App\Filament\Support\{StudioMediaActions,StudioFormErrors};
use App\Services\MediaService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
final class UploadMedia extends CreateRecord
{
    protected static string $resource=MediaResource::class;
    protected function handleRecordCreation(array $data): Model
    {
        try {
            $file=$data['file']??null;
            if (!$file instanceof UploadedFile) throw ValidationException::withMessages(['file'=>'Select a new uploaded file.']);
            return app(MediaService::class)->upload(StudioMediaActions::actor(),$file,$data['alt_text']??null);
        } catch (ValidationException $e) { throw StudioFormErrors::translate($e); }
    }
    protected function getRedirectUrl(): string { return MediaResource::getUrl('index'); }
}
