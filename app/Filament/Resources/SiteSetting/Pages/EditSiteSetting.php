<?php

declare(strict_types=1);
namespace App\Filament\Resources\SiteSetting\Pages;
use App\Filament\Resources\SiteSetting\SiteSettingResource;
use App\Filament\Support\{StudioFormErrors, StudioMediaActions};
use App\Services\StudioSettingsService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
final class EditSiteSetting extends EditRecord
{
    protected static string $resource=SiteSettingResource::class;
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return array_intersect_key($data,array_flip(['site_name','brand_text','logo_id','favicon_id','og_image_id','footer_text','seo_title','seo_description','hero_animation','marquee_seconds',...array_keys(StudioSettingsService::COLORS)]));
    }
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try { app(StudioSettingsService::class)->updateSettings(StudioMediaActions::actor(),$data); return $record->refresh(); }
        catch (ValidationException $e) { throw StudioFormErrors::translate($e); }
    }
    public function getSubheading(): ?string { return 'Changes take effect on the public website after saving. Check contrast after changing colors; CV versions remain in Resume / CV.'; }
    protected function getRedirectUrl(): string { return SiteSettingResource::getUrl('index'); }
}
