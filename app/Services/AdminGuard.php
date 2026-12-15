<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

final class AdminGuard
{
    public static function allows(?User $actor): bool
    {
        return $actor !== null && $actor->exists && User::query()
            ->whereKey($actor->getKey())->where('is_admin', true)->where('is_active', true)->exists();
    }

    public static function authorize(User $actor): void
    {
        if (!self::allows($actor)) {
            throw new AuthorizationException('An active administrator is required.');
        }
    }
}
