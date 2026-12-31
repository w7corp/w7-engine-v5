<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ImageUploadController;
use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\Api\ModuleTaskController;
use App\Http\Controllers\Api\ModuleViewController;
use App\Http\Controllers\Api\PlatformController;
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
    Route::post('modules/{module}/views/{view}', ModuleViewController::class);
    Route::post('modules/{module}/tasks', [ModuleTaskController::class, 'store']);
    Route::get('module-tasks/{task}', [ModuleTaskController::class, 'show']);
    Route::post('module-tasks/{task}/cancel', [ModuleTaskController::class, 'cancel']);
    Route::apiResource('modules', ModuleController::class)->only(['index', 'show', 'store', 'destroy']);
});
