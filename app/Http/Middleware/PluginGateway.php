<?php

namespace App\Http\Middleware;

use App\Models\Plugin;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class PluginGateway
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        if (! preg_match('/^pv-[a-f0-9]{40}\./', $host)) {
            return $next($request);
        }

        // A short-lived host grants one page only. Never fall through to admin routes.
        $grant = Cache::get('plugin-view:'.$host);
        if (! $grant) {
            return response('页面已过期，请刷新插件', 410);
        }
        $origin = $grant['origin'];
        $self = $request->getSchemeAndHttpHost();
        $headers = [
            'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "frame-ancestors $origin; worker-src 'none'",
            'Access-Control-Allow-Origin' => $origin, 'Vary' => 'Origin',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if (! in_array($request->headers->get('Origin'), [null, $origin, $self], true)) {
            return response('', 403, $headers);
        }
        $methods = ['GET', 'HEAD', 'POST', 'PATCH', 'PUT', 'DELETE'];
        if ($request->isMethod('OPTIONS')) {
            return response('', 204, $headers + ['Access-Control-Allow-Methods' => implode(', ', $methods), 'Access-Control-Allow-Headers' => 'Content-Type, Accept, X-Requested-With']);
        }
        if (! in_array($request->getMethod(), $methods, true)) {
            return response('', 405, $headers);
        }
        $token = PersonalAccessToken::find((int) $grant['token']);
        if (! $token || $token->expires_at?->isPast()) {
            return response('登录已失效', 401, $headers);
        }
        $plugin = Plugin::query()->select(['id', 'project_key', 'install_status', 'runtime_status', 'view_port'])->find((int) $grant['plugin']);
        if (! $plugin || $plugin->install_status !== 'installed' || $plugin->runtime_status !== 'running' || ! $plugin->view_port || $plugin->view_port !== $grant['port']) {
            return response('插件不可用，请重新打开', 409, $headers);
        }
        $uri = $request->getRequestUri();
        if (! str_starts_with($uri, '/') || str_starts_with($uri, '//') || str_contains($uri, '\\')) {
            return response('', 400, $headers);
        }
        $forward = ['Host' => $plugin->viewHost($grant['page'])];
        foreach (['Accept', 'Content-Type', 'Accept-Language', 'Range'] as $key) {
            if ($request->headers->has($key)) {
                $forward[$key] = $request->header($key);
            }
        }
        try {
            $upstream = Http::withoutRedirecting()->connectTimeout(3)->timeout(20)->withHeaders($forward)
                ->withOptions(['proxy' => '', 'stream' => true])
                ->send($request->getMethod(), 'http://127.0.0.1:'.$plugin->view_port.$uri, ['body' => $request->getContent()]);
        } catch (ConnectionException) {
            return response('插件服务连接失败', 502, $headers);
        }
        if ($upstream->redirect()) {
            $location = $upstream->header('Location');
            if (! preg_match('~^/(?!/)[^\\\\]*$~D', $location)) {
                return response('插件重定向无效', 502, $headers);
            }
            $headers['Location'] = $self.$location;
        }
        foreach (['Content-Type', 'Content-Range', 'Accept-Ranges'] as $key) {
            if ($upstream->header($key) !== '') {
                $headers[$key] = $upstream->header($key);
            }
        }
        $stream = $upstream->toPsrResponse()->getBody();

        return response()->stream(static function () use ($stream) {
            try {
                while (! $stream->eof()) {
                    echo $stream->read(65536);
                }
            } finally {
                $stream->close();
            }
        }, $upstream->status(), $headers);
    }
}
