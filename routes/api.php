<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('user')->controller(AuthController::class)->group(function (): void {
    Route::post('login', 'login')->middleware('throttle:10,1');
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('info', 'info');
        Route::post('logout', 'logout');
    });
});
