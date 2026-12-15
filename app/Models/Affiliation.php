<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\HasPublicationStatus;

class Affiliation extends Model
{
    use SoftDeletes, HasPublicationStatus;

    protected $table = 'affiliations';

    protected $fillable = [
        'name',
        'logo_id',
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

    public function logo(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'logo_id');
    }
}
