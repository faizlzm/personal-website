<?php

declare(strict_types=1);

namespace App\Policies;

final class ActivityLogPolicy extends PortfolioContentPolicy
{
    public function create(\App\Models\User $user): bool { return false; }
    public function update(\App\Models\User $user, \Illuminate\Database\Eloquent\Model $model): bool { return false; }
}
