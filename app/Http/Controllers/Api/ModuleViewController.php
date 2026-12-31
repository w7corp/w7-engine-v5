<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\Module;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ModuleViewController extends Controller
{
    public function __invoke(Request $request, Module $module, string $view): JsonResponse
    {
        $page = collect($module->pages())->firstWhere('name', '===', $view);
        if (! $page) {
            throw new BusinessException('模块页面不存在', 404);
        }
        if ($module->install_status !== 'installed' || $module->runtime_status !== 'running' || $module->active_task_id) {
            throw new BusinessException('请先启动模块并等待操作完成', 409);
        }
        if (! $module->view_port) {
            throw new BusinessException('请先在模块设置中保存并重新部署，以启用页面代理', 409);
        }
        if ($page['type'] === 'wujie' && ! $request->boolean('trusted')) {
            throw new BusinessException('请先确认信任此模块', 403);
        }

        $origin = $request->headers->get('Origin') ?? $request->getSchemeAndHttpHost();
        if ($origin !== $request->getSchemeAndHttpHost() && ! in_array($origin, config('cors.allowed_origins'), true)) {
            throw new BusinessException('管理端来源无效', 403);
        }
        $token = $request->user()->currentAccessToken();
        if (! $request->bearerToken()) {
            throw new BusinessException('请重新登录', 401);
        }
        $domain = $request->getHost();
        if (in_array($domain, ['127.0.0.1', 'localhost', '[::1]'], true)) {
            $domain = 'localhost';
        } elseif (filter_var($domain, FILTER_VALIDATE_IP)) {
            throw new BusinessException('远程访问模块需要配置域名和泛域名解析', 422);
        }

        $host = 'mv-'.bin2hex(random_bytes(20)).'.'.$domain;
        $port = $request->getPort();
        $url = $request->getScheme().'://'.$host.(in_array($port, [80, 443], true) ? '' : ':'.$port).'/';
        Cache::put('module-view:'.$host, [
            'origin' => $origin, 'module' => $module->id, 'port' => $module->view_port, 'page' => $view, 'token' => $token->getKey(),
        ], now()->addMinutes(30));

        return $this->success($page + ['url' => $url])->header('Cache-Control', 'no-store');
    }
}
