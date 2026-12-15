<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfileStat extends Model
{
    protected $table = 'profile_stats';

    protected $fillable = [
        'profile_id',
        'label',
        'value',
        'sort_order',
        'is_visible',
    ];
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
        ];
    }

    public function profile(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_id');
    }
}
