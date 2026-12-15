<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AchievementMedia extends Model
{
    protected $table = 'achievement_media';

    protected $fillable = [
        'achievement_id',
        'media_id',
        'label',
        'caption',
        'sort_order',
    ];

    public function achievement(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Achievement::class, 'achievement_id');
    }

    public function media(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_id');
    }
}
