<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Navigation\NavigationItem;

final class StudioNavigation
{
    public static function items(): array
    {
        return [
            NavigationItem::make('Content overview')->group('Workspace')->icon('heroicon-o-squares-2x2')->sort(10)
                ->url(fn (): string => route('filament.admin.pages.dashboard').'#studio-content'),
            NavigationItem::make('Recent activity')->group('Workspace')->icon('heroicon-o-clock')->sort(20)
                ->url(fn (): string => route('filament.admin.pages.dashboard').'#studio-activity'),
            NavigationItem::make('View website')->group('Public website')->icon('heroicon-o-arrow-top-right-on-square')->sort(10)
                ->url(fn (): string => route('portfolio.home'), shouldOpenInNewTab: true),
            NavigationItem::make('Project catalogue')->group('Public website')->icon('heroicon-o-folder')->sort(20)
                ->url(fn (): string => route('portfolio.projects.index'), shouldOpenInNewTab: true),
        ];
    }
}
