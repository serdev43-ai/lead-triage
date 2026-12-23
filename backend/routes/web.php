<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\StatsController;
use Illuminate\Support\Facades\Route;

// The panel lives on the same origin, so it uses an ordinary session cookie with CSRF protection.
Route::prefix('api/panel')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/stats', StatsController::class);
        Route::get('/leads', [LeadController::class, 'index']);
        Route::get('/leads/{lead}', [LeadController::class, 'show']);
        Route::post('/leads/{lead}/take', [LeadController::class, 'take']);
        Route::post('/leads/{lead}/snooze', [LeadController::class, 'snooze']);
        Route::post('/leads/{lead}/close', [LeadController::class, 'close']);
        Route::post('/leads/{lead}/classify', [LeadController::class, 'classify']);

        Route::post('/demo/telegram', [DemoController::class, 'telegram']);
        Route::post('/demo/email', [DemoController::class, 'email']);
    });
});
