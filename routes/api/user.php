<?php

use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active'])->prefix('user')->name('user.')->group(function () {
    Route::get('/', [UserController::class, 'user'])->name('user');
});
