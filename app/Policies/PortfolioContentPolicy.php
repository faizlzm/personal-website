<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\AdminGuard;
use Illuminate\Database\Eloquent\Model;

class PortfolioContentPolicy
{
    public function viewAny(User $user): bool { return AdminGuard::allows($user); }
    public function view(User $user, Model $model): bool { return AdminGuard::allows($user); }
    public function create(User $user): bool { return AdminGuard::allows($user); }
    public function update(User $user, Model $model): bool { return AdminGuard::allows($user); }
    // Default destructive resource actions disabled; use guarded service actions instead.
    public function delete(User $user, Model $model): bool { return false; }
    public function deleteAny(User $user): bool { return false; }
    public function forceDelete(User $user, Model $model): bool { return false; }
    public function forceDeleteAny(User $user): bool { return false; }
    public function restore(User $user, Model $model): bool { return false; }
    public function restoreAny(User $user): bool { return false; }
    public function replicate(User $user, Model $model): bool { return false; }
    public function reorder(User $user): bool { return false; }
}
