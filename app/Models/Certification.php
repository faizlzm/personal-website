<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\HasPublicationStatus;

class Certification extends Model
{
    use SoftDeletes, HasPublicationStatus;

    protected $table = 'certifications';

    protected $fillable = [
        'title',
        'issuer',
        'issued_on',
        'expires_on',
        'credential_id',
        'show_credential_id',
        'verification_url',
        'thumbnail_id',
        'document_id',
        'sort_order',
    ];
    protected $attributes = ['status' => 'draft'];
    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'expires_on' => 'date',
            'show_credential_id' => 'boolean',
            'status' => \App\Enums\PublicationStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function thumbnail(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'thumbnail_id');
    }

    public function document(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'document_id');
    }
}
