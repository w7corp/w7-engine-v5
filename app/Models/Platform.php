<?php

namespace App\Models;

use Database\Factories\PlatformFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

#[Fillable(['vendor', 'type', 'name', 'app_id', 'logo', 'status', 'remark'])]
class Platform extends Model
{
    /** @use HasFactory<PlatformFactory> */
    use HasFactory;

    public const TYPES = [
        'wechat' => ['official' => '微信公众号', 'miniapp' => '微信小程序'],
        'douyin' => ['miniapp' => '抖音小程序', 'minigame' => '抖音小游戏', 'livegame' => '抖音直播小玩法'],
        'kuaishou' => ['miniapp' => '快手小程序', 'minigame' => '快手小游戏', 'livegame' => '快手直播小玩法'],
    ];

    public function configuration(): PlatformConfig
    {
        $vendor = $this->getAttribute('vendor');
        $type = $this->getAttribute('type');
        if (! isset(self::TYPES[$vendor][$type])) {
            throw new LogicException('未知平台类型');
        }
        $model = match ([$vendor, $type]) {
            ['wechat', 'official'], ['wechat', 'miniapp'] => new WechatConfig,
            ['douyin', 'miniapp'] => new DouyinMiniAppConfig,
            ['kuaishou', 'miniapp'] => new KuaishouMiniAppConfig,
            default => new PlatformConfig,
        };
        $model->setTable("platform_{$vendor}_{$type}");
        $model->setAttribute('platform_id', $this->getKey());

        return $model;
    }

    public function loadConfiguration(): PlatformConfig
    {
        return $this->configuration()->newQuery()->whereKey($this->getKey())->firstOrFail();
    }

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }
}
