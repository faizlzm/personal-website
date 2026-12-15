<?php

declare(strict_types=1);

namespace App\Policies;

final class ProfilePolicy extends PortfolioContentPolicy
{
    public function create(\App\Models\User $user): bool { return false; }
}
