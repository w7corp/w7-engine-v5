<?php

use App\Exceptions\BusinessException;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PluginGateway;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('api')->prefix('callback')->name('callback.')->group(base_path('routes/callback.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(PluginGateway::class);
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $error, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = match (true) {
                $error instanceof BusinessException => $error->getCode(),
                $error instanceof AuthenticationException => 401,
                $error instanceof ValidationException => 422,
                $error instanceof HttpExceptionInterface => $error->getStatusCode(),
                default => 500,
            };

            $message = match ($status) {
                401 => '请重新登录',
                403 => '无操作权限',
                404 => '资源不存在',
                405 => '请求方式错误',
                409 => '资源状态冲突',
                422 => '参数验证失败',
                429 => '请求过于频繁，请稍后重试',
                default => $status >= 500 ? '系统内部错误，请稍后重试' : '请求失败',
            };
            $data = null;
            if ($error instanceof BusinessException) {
                $message = $error->getMessage();
                $data = $error->data;
            } elseif ($error instanceof ValidationException) {
                $message = $error->validator->errors()->first() ?: $message;
                $data = ['errors' => $error->errors()];
            }

            $headers = $error instanceof HttpExceptionInterface ? $error->getHeaders() : [];

            return response()->json(['code' => $status, 'message' => $message, 'data' => $data], $status, $headers);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
