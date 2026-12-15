<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\IsPortfolioSingleton;

class SiteSetting extends Model
{
    use IsPortfolioSingleton;

    protected $table = 'site_settings';

    protected $fillable = [
        'site_name',
        'brand_text',
        'logo_id',
        'favicon_id',
        'active_resume_id',
        'accent_color',
        'background_color',
        'ink_color',
        'soft_color',
        'border_color',
        'hero_animation',
        'marquee_seconds',
        'seo_title',
        'seo_description',
        'og_image_id',
        'footer_text',
    ];
    protected function casts(): array
    {
        return [
            'hero_animation' => 'boolean',
        ];
    }

    public function logo(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'logo_id');
    }

    public function favicon(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'favicon_id');
    }

    public function activeResume(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Resume::class, 'active_resume_id');
    }

    public function ogImage(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'og_image_id');
    }
}
