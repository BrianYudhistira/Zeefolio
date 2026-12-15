<?php

use App\Http\Controllers\Admin\GlobalProjectCategoryController;
use App\Http\Controllers\Admin\GlobalSkillCategoryController;
use App\Http\Controllers\Admin\GlobalSkillController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\MemberPortfolioController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

// System & Activity Logs (permission: logs.view)
Route::middleware('permission:logs.view')
    ->prefix('logs')
    ->name('logs.')
    ->group(function () {
        Route::get('/', [LogController::class, 'index'])->name('index');
    });

// Member Accounts & Portfolios
Route::prefix('members')->name('members.')->group(function () {
    Route::get('/', [MemberPortfolioController::class, 'index'])
        ->middleware('permission:members.view')
        ->name('index');
    Route::post('/', [MemberPortfolioController::class, 'store'])
        ->middleware('permission:members.create')
        ->name('store');
    Route::put('/{member}', [MemberPortfolioController::class, 'update'])
        ->middleware('permission:members.edit')
        ->name('update');
    Route::delete('/{member}', [MemberPortfolioController::class, 'destroy'])
        ->middleware('permission:members.delete')
        ->name('destroy');
    Route::get('/{member}/preview', [MemberPortfolioController::class, 'preview'])
        ->middleware('permission:members.view')
        ->name('preview');
    Route::put('/skills/{techStack}/promote', [MemberPortfolioController::class, 'promoteSkill'])
        ->middleware('permission:skills.promote')
        ->name('skills.promote');
});

// Spatie Roles & Permissions (RBAC)
Route::prefix('roles')->name('roles.')->group(function () {
    Route::get('/', [RoleController::class, 'index'])
        ->middleware('permission:roles.manage|permissions.manage')
        ->name('index');

    Route::middleware('permission:roles.manage')->group(function () {
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
    });
});

Route::middleware('permission:permissions.manage')
    ->prefix('permissions')
    ->name('permissions.')
    ->group(function () {
        Route::post('/', [PermissionController::class, 'store'])->name('store');
        Route::put('/{permission}', [PermissionController::class, 'update'])->name('update');
        Route::delete('/{permission}', [PermissionController::class, 'destroy'])->name('destroy');
    });

// Global Platform Settings (permission: settings.manage)
Route::middleware('permission:settings.manage')
    ->prefix('settings')
    ->name('settings.')
    ->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');

        Route::post('/global-skills', [GlobalSkillController::class, 'store'])->name('skills.store');
        Route::put('/global-skills/{techStack}', [GlobalSkillController::class, 'update'])->name('skills.update');
        Route::delete('/global-skills/{techStack}', [GlobalSkillController::class, 'destroy'])->name('skills.destroy');

        Route::post('/categories', [GlobalSkillCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [GlobalSkillCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [GlobalSkillCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::post('/project-categories', [GlobalProjectCategoryController::class, 'store'])->name('project-categories.store');
        Route::put('/project-categories/{projectCategory}', [GlobalProjectCategoryController::class, 'update'])->name('project-categories.update');
        Route::delete('/project-categories/{projectCategory}', [GlobalProjectCategoryController::class, 'destroy'])->name('project-categories.destroy');
    });
