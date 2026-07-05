<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortfolioController::class, 'show'])->name('portfolio');

/*
 * Admin authentication (Laravel session guard, single seeded administrator).
 */
Route::post('/admin/login', [AuthController::class, 'login'])->middleware('guest')->name('admin.login');
Route::post('/admin/logout', [AuthController::class, 'logout'])->middleware('auth')->name('admin.logout');

/*
 * Admin content API — same-origin, session-protected. Not part of the public
 * surface; every write flows through a Form Request → Action → cache flush.
 */
Route::prefix('api/admin')->middleware('auth')->name('admin.api.')->group(function () {
    Route::get('user', [AuthController::class, 'me'])->name('user');

    require __DIR__.'/admin.php';
});

/*
 * Admin SPA shell. Kept last so it never shadows the auth/API routes above; the
 * Vue router owns everything under /admin and redirects to login when needed.
 */
Route::get('/admin/{path?}', [AdminController::class, 'index'])
    ->where('path', '.*')
    ->name('admin');
