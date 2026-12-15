<?php

use App\Http\Controllers\PublicSite\{DiscoveryController, HomeController, ProjectController};
use App\Http\Middleware\PortfolioPublicHeaders;
use Illuminate\Support\Facades\Route;

Route::middleware(PortfolioPublicHeaders::class)->group(function (): void {
    Route::get('/', HomeController::class)->name('portfolio.home');
    Route::get('/projects', [ProjectController::class, 'index'])->name('portfolio.projects.index');
    Route::get('/projects/{slug}', [ProjectController::class, 'show'])->name('portfolio.projects.show');
    Route::get('/sitemap.xml', [DiscoveryController::class, 'sitemap'])->name('portfolio.sitemap');
    Route::get('/robots.txt', [DiscoveryController::class, 'robots'])->name('portfolio.robots');
});
