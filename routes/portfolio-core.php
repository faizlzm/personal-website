<?php

declare(strict_types=1);

use App\Http\Controllers\PublicSite\MediaController;
use Illuminate\Support\Facades\Route;

// Loaded from routes/web.php, which already receives the web middleware group.
Route::get('/media/{uuid}', [MediaController::class,'show'])->whereUuid('uuid')->name('portfolio.media.show');
Route::get('/media/{uuid}/thumb', [MediaController::class,'thumbnail'])->whereUuid('uuid')->name('portfolio.media.thumbnail');
// Separate path avoids collision with the future Filament /admin/media resource.
Route::get('/admin/media-preview/{uuid}', [MediaController::class,'preview'])->whereUuid('uuid')->name('portfolio.media.preview');
Route::get('/cv/download',[MediaController::class,'cv'])->name('portfolio.cv.download');
