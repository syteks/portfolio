<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminContentController;
use App\Http\Controllers\Admin\AvatarController;
use App\Http\Controllers\Admin\ContentResourceController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\VersionController;
use Illuminate\Support\Facades\Route;

/*
 * Admin content resource routes. Loaded inside the session-protected
 * `api/admin` group in routes/web.php, so every route here is already
 * authenticated and prefixed.
 */

Route::get('content', [AdminContentController::class, 'index'])->name('content');

Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

Route::get('versions', [VersionController::class, 'index'])->name('versions.index');
Route::post('versions/{version}/restore', [VersionController::class, 'restore'])->name('versions.restore');

Route::post('avatars', [AvatarController::class, 'store'])->name('avatars.store');
Route::post('avatars/reorder', [AvatarController::class, 'reorder'])->name('avatars.reorder');
Route::delete('avatars/{id}', [AvatarController::class, 'destroy'])->whereNumber('id')->name('avatars.destroy');

/*
 * Generic list-resource CRUD. Registered last so the fixed routes above win;
 * {resource} is a registry slug (skills, experiences, education, …).
 */
Route::get('{resource}', [ContentResourceController::class, 'index'])->name('resource.index');
Route::post('{resource}', [ContentResourceController::class, 'store'])->name('resource.store');
Route::post('{resource}/reorder', [ContentResourceController::class, 'reorder'])->name('resource.reorder');
Route::put('{resource}/{id}', [ContentResourceController::class, 'update'])->whereNumber('id')->name('resource.update');
Route::delete('{resource}/{id}', [ContentResourceController::class, 'destroy'])->whereNumber('id')->name('resource.destroy');
