<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\PreventIndexing;

// Web Routes
Route::get('/', fn () => auth()->check()
    ? redirect()->route('admin.dashboard')
    : redirect()->route('admin.login')
)->name('root');


// Dashboard Routes
Route::prefix('admin')
    ->name('admin.')
    ->middleware(PreventIndexing::class)
    ->group(function () {
        require __DIR__.'/web/auth.php';

        Route::middleware('auth')->group(function () {
            require __DIR__.'/web/dashboard/overview.php';
            require __DIR__.'/web/dashboard/content.php';
            require __DIR__.'/web/dashboard/administration.php';
        });
    });

// Public Portfolio Routes
require __DIR__.'/web/portfolio.php';
