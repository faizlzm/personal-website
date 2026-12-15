<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\{MediaAsset, Section, SiteSetting, User};
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Only active administrators may write public configuration. All writes use the shared lock. */
final class StudioSettingsService
{
    public const DEFAULT_NAV = [
        'home' => ['Home', 'home-icon'], 'about' => ['About', 'user'],
        'affiliations' => ['Affiliations', 'affiliation-icon'], 'experience' => ['Experience', 'work'],
        'projects' => ['Projects', 'grid'], 'skills' => ['Technologies', 'layers'],
        'education' => ['Education', 'education-icon'], 'achievements' => ['Achievements', 'award'],
        'certifications' => ['Certifications', 'certificate'], 'contact' => ['Contact', 'mail'],
    ];

    public const COLORS = [
        'accent_color' => '#C45120', 'background_color' => '#FAF9F6',
        'ink_color' => '#142338', 'soft_color' => '#F8D5BA', 'border_color' => '#E8E3DC',
    ];

    public function __construct(private PortfolioWriteLock $lock, private PrivateMediaFiles $files,
        private AuditService $audit, private PortfolioCacheService $cache) {}

    public function updateSettings(User $actor, array $data): SiteSetting
    {
        AdminGuard::authorize($actor);
        $rules = [
            'site_name'=>'sometimes|required|string|max:150', 'brand_text'=>'sometimes|required|string|max:40',
            'footer_text'=>'sometimes|nullable|string|max:255', 'seo_title'=>'sometimes|nullable|string|max:160',
            'seo_description'=>'sometimes|nullable|string|max:320', 'hero_animation'=>'sometimes|required|boolean',
            'marquee_seconds'=>'sometimes|required|integer|min:12|max:60',
        ];
        foreach (array_keys(self::COLORS) as $field) $rules[$field] = ['sometimes','required','string','regex:/^#[0-9a-fA-F]{6}$/D'];
        foreach (['logo_id','favicon_id','og_image_id'] as $field) $rules[$field] = 'sometimes|nullable|integer|min:1';
        $this->allowOnly($data, $rules);
        $data = Validator::validate($data, $rules);
        return $this->lock->run(function () use ($actor, $data) {
            AdminGuard::authorize($actor);
            $settings = SiteSetting::query()->lockForUpdate()->findOrFail(1);
            foreach (['logo_id','favicon_id','og_image_id'] as $field) {
                if (isset($data[$field]) && !$this->files->available(MediaAsset::find($data[$field]), PrivateMediaFiles::IMAGE_MIMES)) {
                    $this->fail($field, 'Select an existing image from Media library.');
                }
            }
            $settings->fill($data);
            if ($settings->isDirty()) {
                $settings->save();
                $this->audit->record($actor, 'update_site_settings', $settings);
                $this->cache->invalidate();
            }
            return $settings;
        });
    }

    public function updateSection(User $actor, Section $section, array $data): Section
    {
        AdminGuard::authorize($actor);
        $rules = [
            'heading'=>'sometimes|nullable|string|max:180', 'subtitle'=>'sometimes|nullable|string|max:2000',
            'is_visible'=>'sometimes|required|boolean', 'sort_order'=>'sometimes|required|integer|min:0|max:1000',
            'nav_label'=>'sometimes|nullable|string|max:60', 'nav_visible'=>'sometimes|required|boolean',
        ];
        $this->allowOnly($data, $rules);
        $data = Validator::validate($data, $rules);
        return $this->lock->run(function () use ($actor, $section, $data) {
            AdminGuard::authorize($actor);
            $section = Section::query()->lockForUpdate()->findOrFail($section->getKey());
            if (!array_key_exists($section->key, self::DEFAULT_NAV)) $this->fail('data', 'Unknown section.');
            if ($section->key === 'home') {
                if (array_key_exists('is_visible',$data) && !(bool)$data['is_visible']) $this->fail('is_visible','Home cannot be hidden.');
                if (array_key_exists('nav_visible',$data) && !(bool)$data['nav_visible']) $this->fail('nav_visible','Home navigation cannot be hidden.');
                if (array_key_exists('sort_order',$data) && (int)$data['sort_order'] !== 0) $this->fail('sort_order','Home must remain first.');
                if (array_key_exists('heading',$data) || array_key_exists('subtitle',$data)) $this->fail('heading','Edit the Home copy in Profile.');
                $data += ['is_visible'=>true, 'nav_visible'=>true, 'sort_order'=>0];
            } elseif (array_key_exists('sort_order',$data) && (int)$data['sort_order'] < 1) {
                $this->fail('sort_order','Use 1–1000 for sections after Home.');
            }
            $section->fill($data);
            if ($section->isDirty()) {
                $section->save();
                $this->audit->record($actor, 'update_section', $section);
                $this->cache->invalidate();
            }
            return $section;
        });
    }

    private function allowOnly(array $data, array $rules): void
    {
        if (array_diff(array_keys($data),array_keys($rules))) $this->fail('data','Unsupported or protected field.');
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field=>$message]);
    }
}
