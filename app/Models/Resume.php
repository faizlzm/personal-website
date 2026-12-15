<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Resume extends Model
{
    protected $table = 'resumes';

    protected $fillable = [
        'version',
        'file_id',
        'issued_on',
    ];
    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
        ];
    }

    public function file(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'file_id');
    }
}
