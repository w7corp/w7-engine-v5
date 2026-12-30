<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformConfig extends Model
{
    protected $primaryKey = 'platform_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['app_secret'];

    protected $hidden = ['app_secret', 'token', 'encoding_aes_key', 'platform_id'];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['app_secret' => 'encrypted'];
    }
}
