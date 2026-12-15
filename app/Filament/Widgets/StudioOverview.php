<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\User;
use App\Services\{AdminGuard, StudioDashboardService};
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

final class StudioOverview extends Widget
{
    protected string $view = 'filament.widgets.studio-overview';
    protected int | string | array $columnSpan = 'full';
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        if (Filament::getCurrentPanel()?->getId() !== 'admin') return false;
        $actor = Filament::auth()->user();
        return $actor instanceof User && AdminGuard::allows($actor);
    }

    protected function getViewData(): array
    {
        abort_unless(static::canView(), 403);
        return app(StudioDashboardService::class)->snapshot(Filament::auth()->user());
    }
}
