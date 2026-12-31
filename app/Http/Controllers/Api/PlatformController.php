<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\PlatformRequest;
use App\Models\DouyinMiniAppConfig;
use App\Models\KuaishouMiniAppConfig;
use App\Models\Platform;
use App\Models\WechatConfig;
use App\Services\PlatformCallback;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlatformController extends Controller
{
    public function __construct(private readonly PlatformCallback $callbacks) {}

    public function types(): JsonResponse
    {
        return $this->success(Platform::TYPES);
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'vendor' => ['string', Rule::in(array_keys(Platform::TYPES))],
            'type' => ['string', Rule::in(array_keys(array_merge(...array_values(Platform::TYPES))))],
            'status' => ['boolean'],
            'keyword' => ['string', 'max:191'],
            'page' => ['integer', 'min:1'],
            'page_size' => ['integer', 'between:1,100'],
        ]);
        $query = Platform::query()->select(['id', 'name', 'vendor', 'type', 'app_id', 'logo', 'remark', 'status', 'created_at', 'updated_at']);
        foreach (['vendor', 'type', 'status'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (isset($filters['keyword'])) {
            $pattern = '%'.$filters['keyword'].'%';
            $query->where(function ($query) use ($pattern): void {
                $query->whereLike('name', $pattern)->orWhereLike('app_id', $pattern);
            });
        }

        return $this->success($query->latest('id')->paginate($filters['page_size'] ?? 20));
    }

    /** @return array<string,string|null> */
    private function platformServer(Request $request, ?Platform $platform = null): array
    {
        return [
            'host' => $request->getHost(),
            'server_url' => $platform ? route('callback.message', ['callbackPlatform' => $this->callbacks->encode($platform->id)]) : null,
        ];
    }

    public function kuaishouDefaults(Request $request): JsonResponse
    {
        return $this->success(['host' => $request->getHost()])->header('Cache-Control', 'private, no-store');
    }

    public function douyinDefaults(Request $request): JsonResponse
    {
        return $this->success($this->platformServer($request))->header('Cache-Control', 'private, no-store');
    }

    /** @return array<string,string|null> */
    private function wechatServer(Request $request, ?Platform $platform = null): array
    {
        $ip = $request->server('SERVER_ADDR');

        return $this->platformServer($request, $platform) + [
            'server_ip' => is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null,
        ];
    }

    public function wechatDefaults(Request $request): JsonResponse
    {
        $defaults = $this->wechatServer($request);
        foreach (WechatConfig::LENGTHS as $key => $length) {
            $defaults[$key] = Str::random($length);
        }

        return $this->success($defaults)->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, Platform $platform): JsonResponse
    {
        $config = $platform->loadConfiguration();
        $public = $config->toArray();
        $public['app_secret'] = $config->getAttribute('app_secret');
        if ($config instanceof WechatConfig) {
            $public += $this->wechatServer($request, $platform);
            foreach (array_keys(WechatConfig::LENGTHS) as $key) {
                $public[$key] = $config->getAttribute($key);
            }
        } elseif ($config instanceof DouyinMiniAppConfig) {
            $public += $this->platformServer($request, $platform);
            $public['webhook_app_secret'] = $config->getAttribute('webhook_app_secret');
        } elseif ($config instanceof KuaishouMiniAppConfig) {
            $public += $this->platformServer($request, $platform);
        }

        return $this->success($platform->toArray() + ['config' => $public])
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(PlatformRequest $request): JsonResponse
    {
        return $this->save($request, new Platform);
    }

    public function update(PlatformRequest $request, Platform $platform): JsonResponse
    {
        return $this->save($request, $platform);
    }

    private function save(PlatformRequest $request, Platform $platform): JsonResponse
    {
        $creating = ! $platform->exists;
        $data = $request->validated();
        $config = $data['config'] ?? [];
        unset($data['config']);
        foreach (['app_secret', 'token', 'encoding_aes_key'] as $field) {
            if (! isset($config[$field])) {
                unset($config[$field]);
            }
        }
        try {
            DB::transaction(function () use ($platform, $creating, $data, $config): void {
                $platform->fill($data)->save();
                if ($creating || $config !== []) {
                    $detail = $creating ? $platform->configuration() : $platform->loadConfiguration();
                    $detail->fill($config)->save();
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessException('该平台类型下 AppID 已存在', 409);
        }

        return $this->success(['id' => $platform->getKey()], status: $creating ? 201 : 200);
    }

    public function destroy(Platform $platform): JsonResponse
    {
        $platform->delete();

        return $this->success();
    }
}
