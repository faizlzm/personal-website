<?php

declare(strict_types=1);
namespace App\Filament\Resources\Section\Pages;
use App\Filament\Resources\Section\SectionResource;
use App\Filament\Support\{StudioFormErrors,StudioMediaActions};
use App\Services\StudioSettingsService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
final class EditSection extends EditRecord
{
    protected static string $resource=SectionResource::class;
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return array_intersect_key($data,array_flip($this->getRecord()->key==='home'?['nav_label']:['heading','subtitle','is_visible','sort_order','nav_label','nav_visible']));
    }
    protected function handleRecordUpdate(Model $record,array $data): Model
    {
        try { app(StudioSettingsService::class)->updateSection(StudioMediaActions::actor(),$record,$data); return $record->refresh(); }
        catch (ValidationException $e) { throw StudioFormErrors::translate($e); }
    }
    public function getSubheading(): ?string { return $this->getRecord()->key==='home'?'Home is always visible and first. Use Profile for Home text.':'Saving changes updates the public landing page and navigation.'; }
    protected function getRedirectUrl(): string { return SectionResource::getUrl('index'); }
}
