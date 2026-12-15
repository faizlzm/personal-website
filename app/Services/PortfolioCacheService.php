<?php

declare(strict_types=1);

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PortfolioCacheService
{
    private const VERSION = 'portfolio:public:version:v02';

    /** Only pass public DTO/array builders. Never cache authorization or private previews. */
    public function rememberPublic(string $key, Closure $builder): mixed
    {
        $version = Cache::rememberForever(self::VERSION, fn () => (string) Str::uuid());
        return Cache::remember('portfolio:public:'.$version.':'.hash('sha256', $key), 600, $builder);
    }

    public function invalidate(): void
    {
        $callback = fn () => Cache::forever(self::VERSION, (string) Str::uuid());
        if (DB::transactionLevel() > 0) {
            DB::afterCommit($callback);
        } else {
            $callback();
        }
    }
}
