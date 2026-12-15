<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\HasPublicationStatus;

class Project extends Model
{
    use SoftDeletes, HasPublicationStatus;

    protected $table = 'projects';

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'short_description',
        'project_year',
        'role',
        'overview',
        'problem',
        'solution',
        'process',
        'responsibilities',
        'results',
        'cover_id',
        'repository_url',
        'demo_url',
        'documentation_url',
        'is_featured',
        'seo_title',
        'meta_description',
        'sort_order',
    ];
    protected $attributes = ['status' => 'draft'];
    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'status' => \App\Enums\PublicationStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'category_id');
    }

    public function cover(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_id');
    }

    public function gallery(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProjectMedia::class, 'project_id');
    }

    public function technologies(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Technology::class, 'project_technology')->withPivot('sort_order')->withTimestamps()->orderByPivot('sort_order');
    }
}
