<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\IsPortfolioSingleton;

class Profile extends Model
{
    use IsPortfolioSingleton;

    protected $table = 'profiles';

    protected $fillable = [
        'full_name',
        'professional_title',
        'hero_eyebrow',
        'hero_headline',
        'hero_editorial',
        'hero_description',
        'profile_photo_id',
        'photo_position_x',
        'photo_position_y',
        'primary_cta',
        'secondary_cta',
        'about_heading',
        'biography',
        'contact_heading',
        'contact_description',
        'contact_email',
    ];

    public function photo(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'profile_photo_id');
    }

    public function stats(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProfileStat::class, 'profile_id');
    }

    public function socialLinks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SocialLink::class, 'profile_id');
    }
}
