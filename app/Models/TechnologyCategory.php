<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\HasPublicationStatus;

class TechnologyCategory extends Model
{
    use SoftDeletes, HasPublicationStatus;

    protected $table = 'technology_categories';

    protected $fillable = [
        'name',
        'slug',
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

    public function technologies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Technology::class, 'category_id');
    }
}
