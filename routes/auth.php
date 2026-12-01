<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\OrganizerRequestController;
use App\Http\Middleware\CountUniqueVisitor;
use Illuminate\Support\Facades\Route;

Route::middleware(['guest', 'cache.headers:private;no_store'])->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->middleware(CountUniqueVisitor::class)
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')->name('password.store');
});

Route::prefix('organizador/solicitar')->name('organizer-request.')
    ->middleware('cache.headers:private;no_store')->group(function () {
        Route::get('/', [OrganizerRequestController::class, 'create'])->name('create');
        Route::post('/', [OrganizerRequestController::class, 'store'])->middleware('throttle:8,60')->name('store');
        Route::get('{stage}/{id}', [OrganizerRequestController::class, 'link'])
            ->whereIn('stage', ['confirm', 'activate'])->where('id', '[1-9][0-9]{0,17}')->name('link');
        Route::post('{stage}/{id}', [OrganizerRequestController::class, 'redeem'])
            ->whereIn('stage', ['confirm', 'activate'])->where('id', '[1-9][0-9]{0,17}')->middleware('throttle:12,1')->name('redeem');
    });

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
