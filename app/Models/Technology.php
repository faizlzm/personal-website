<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\HasPublicationStatus;

class Technology extends Model
{
    use SoftDeletes, HasPublicationStatus;

    protected $table = 'technologies';

    protected $fillable = [
        'category_id',
        'name',
        'icon_id',
        'website_url',
        'sort_order',
    ];
    protected $attributes = ['status' => 'draft'];
    protected function casts(): array
    {
        return [
            'status' => \App\Enums\PublicationStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TechnologyCategory::class, 'category_id');
    }

    public function icon(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'icon_id');
    }

    public function projects(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_technology')->withPivot('sort_order')->withTimestamps()->orderByPivot('sort_order');
    }
}
