<?php

namespace App\Models;

use Illuminate\Support\Str;

class WechatConfig extends PlatformConfig
{
    public const LENGTHS = ['token' => 32, 'encoding_aes_key' => 43];

    protected $fillable = ['app_secret', 'original_id', 'token', 'encoding_aes_key'];

    protected static function booted(): void
    {
        static::creating(static function (self $config): void {
            foreach (self::LENGTHS as $key => $length) {
                if ($config->getAttribute($key) === null) {
                    $config->setAttribute($key, Str::random($length));
                }
            }
        });
    }

    /** @return array<string,string> */
    protected function casts(): array
    {
        return parent::casts() + ['token' => 'encrypted', 'encoding_aes_key' => 'encrypted'];
    }
}
