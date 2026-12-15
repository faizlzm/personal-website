<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\HasPublicationStatus;

class Achievement extends Model
{
    use SoftDeletes, HasPublicationStatus;

    protected $table = 'achievements';

    protected $fillable = [
        'title',
        'award',
        'organizer',
        'awarded_on',
        'description',
        'cover_id',
        'sort_order',
    ];
    protected $attributes = ['status' => 'draft'];
    protected function casts(): array
    {
        return [
            'awarded_on' => 'date',
            'status' => \App\Enums\PublicationStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function cover(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_id');
    }

    public function evidence(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AchievementMedia::class, 'achievement_id');
    }
}
