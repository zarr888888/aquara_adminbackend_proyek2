<?php

use Illuminate\Support\Facades\Route;

Route::get('/auth/mobile-turnstile/{action}', \App\Http\Controllers\MobileTurnstileController::class)
    ->middleware('throttle:30,1')->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ]);

Route::get('/', \App\Http\Controllers\AdminPortalController::class)->name('admin.portal');

Route::get('/admin/sos-bahari/{id}/riwayat-status/{event}/bukti', [\App\Http\Controllers\Api\LaporDaruratController::class, 'staffEvidence'])
    ->whereNumber(['id', 'event'])->middleware(['auth:web', 'throttle:30,1'])->name('admin.sos.evidence');

Route::get('/admin/sos-bahari/{id}/foto', [\App\Http\Controllers\Api\LaporDaruratController::class, 'staffPhoto'])
    ->whereNumber('id')->middleware(['auth:web', 'throttle:30,1'])->name('admin.sos.photo');
