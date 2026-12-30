<?php

namespace App\Models;

class DouyinMiniAppConfig extends PlatformConfig
{
    protected $fillable = ['app_secret', 'webhook_app_secret'];

    protected $hidden = ['platform_id', 'app_secret', 'webhook_app_secret'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return parent::casts() + ['webhook_app_secret' => 'encrypted'];
    }
}
