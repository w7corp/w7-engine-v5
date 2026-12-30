<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ImageUploadController;
use App\Http\Controllers\Api\PlatformController;
use App\Http\Controllers\Api\PluginController;
use App\Http\Controllers\Api\PluginTaskController;
use App\Http\Controllers\Api\PluginViewController;
use Illuminate\Support\Facades\Route;

Route::prefix('user')->controller(AuthController::class)->group(function (): void {
    Route::post('login', 'login')->middleware('throttle:10,1');
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('info', 'info');
        Route::post('logout', 'logout');
    });
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('upload/image', ImageUploadController::class);
    Route::get('platforms/types', [PlatformController::class, 'types']);
    Route::get('platforms/kuaishou/miniapp/defaults', [PlatformController::class, 'kuaishouDefaults']);
    Route::get('platforms/douyin/miniapp/defaults', [PlatformController::class, 'douyinDefaults']);
    Route::post('platforms/wechat/{type}/defaults', [PlatformController::class, 'wechatDefaults'])->whereIn('type', ['miniapp', 'official']);
    Route::apiResource('platforms', PlatformController::class);
    Route::post('plugins/{plugin}/views/{view}', PluginViewController::class);
    Route::post('plugins/{plugin}/tasks', [PluginTaskController::class, 'store']);
    Route::get('plugin-tasks/{task}', [PluginTaskController::class, 'show']);
    Route::post('plugin-tasks/{task}/cancel', [PluginTaskController::class, 'cancel']);
    Route::apiResource('plugins', PluginController::class)->only(['index', 'show', 'store', 'destroy']);
});
