<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\HasPublicationStatus;

class Education extends Model
{
    use SoftDeletes, HasPublicationStatus;

    protected $table = 'educations';

    protected $fillable = [
        'institution',
        'degree',
        'start_on',
        'end_on',
        'start_precision',
        'end_precision',
        'is_current',
        'period_label',
        'gpa',
        'gpa_scale',
        'logo_id',
        'sort_order',
    ];
    protected $attributes = ['status' => 'draft'];
    protected function casts(): array
    {
        return [
            'start_on' => 'date',
            'end_on' => 'date',
            'is_current' => 'boolean',
            'gpa' => 'decimal:2',
            'gpa_scale' => 'decimal:2',
            'status' => \App\Enums\PublicationStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function logo(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'logo_id');
    }
}
