<?php

use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Middleware\MobileTokenAuth;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile')->group(function () {
    Route::post('/login', [MobileAuthController::class, 'login']);

    Route::middleware([MobileTokenAuth::class])->group(function () {
        Route::get('/me', [MobileAuthController::class, 'me']);
        Route::get('/dashboard', [MobileAuthController::class, 'me']);
        Route::get('/menus', [MobileAuthController::class, 'menus']);
        Route::post('/change-password', [MobileAuthController::class, 'changePassword']);
        Route::post('/logout', [MobileAuthController::class, 'logout']);
    });
});
