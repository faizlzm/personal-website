<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    protected $table = 'sections';

    protected $fillable = [
        'key',
        'heading',
        'subtitle',
        'is_visible',
        'sort_order',
        'nav_label',
        'nav_visible',
    ];
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'nav_visible' => 'boolean',
        ];
    }

}
