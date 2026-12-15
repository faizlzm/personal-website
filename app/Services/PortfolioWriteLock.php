<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Support\Facades\DB;

final class PortfolioWriteLock
{
    /** Serialize service writes using the existing seeded singleton. No new migration. */
    public function run(Closure $operation): mixed
    {
        return DB::transaction(function () use ($operation) {
            SiteSetting::query()->whereKey(1)->lockForUpdate()->firstOrFail();
            return $operation();
        });
    }
}
