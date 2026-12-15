<?php
use App\Http\Controllers\PublicSite\{HomeController, ProjectController};
use Illuminate\Support\Facades\Route;
Route::get('/', HomeController::class)->name('portfolio.home');
Route::get('/projects',[ProjectController::class,'index'])->name('portfolio.projects.index');
Route::get('/projects/{slug}',[ProjectController::class,'show'])->name('portfolio.projects.show');
