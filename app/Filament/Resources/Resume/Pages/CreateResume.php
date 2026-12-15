<?php

declare(strict_types=1);
namespace App\Filament\Resources\Resume\Pages;
use App\Filament\Resources\Resume\ResumeResource;
use App\Filament\Support\{StudioMediaActions,StudioFormErrors};
use App\Models\MediaAsset;
use App\Services\ResumeService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
final class CreateResume extends CreateRecord
{
    protected static string $resource=ResumeResource::class;
    protected function handleRecordCreation(array $data): Model
    {
        try {
            $actor=StudioMediaActions::actor();
            $asset=MediaAsset::find($data['file_id']??null);
            if (!$asset) throw ValidationException::withMessages(['file_id'=>'Select an existing PDF.']);
            return app(ResumeService::class)->create($actor,$asset,$data['version'],$data['issued_on']??null);
        } catch (ValidationException $e) { throw StudioFormErrors::translate($e); }
    }
    protected function getRedirectUrl(): string { return ResumeResource::getUrl('index'); }
}
