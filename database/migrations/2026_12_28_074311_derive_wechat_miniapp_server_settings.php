<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const TABLE = 'platform_wechat_miniapp';

    private const LISTS = ['ip_whitelist', 'request_domains', 'socket_domains', 'upload_file_domains', 'download_file_domains', 'udp_domains', 'tcp_domains', 'dns_prefetch_domains', 'preconnect_domains'];

    public function up(): void
    {
        foreach (DB::table(self::TABLE)->lazyById(100, 'platform_id') as $row) {
            foreach ([...self::LISTS, 'server_url'] as $column) {
                if (! in_array($row->$column, [null, '', '[]'], true)) {
                    throw new RuntimeException('检测到已配置的微信小程序地址，请先备份并清理旧配置。');
                }
            }
        }
        foreach (DB::table(self::TABLE)->lazyById(100, 'platform_id') as $row) {
            $updates = [];
            foreach (['token' => 32, 'encoding_aes_key' => 43] as $key => $length) {
                if ($row->$key === null) {
                    $updates[$key] = Crypt::encryptString(Str::random($length));
                }
            }
            if ($updates !== []) {
                DB::table(self::TABLE)->where('platform_id', $row->platform_id)->update($updates);
            }
        }
        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->dropColumn([...self::LISTS, 'server_url']);
        });
    }

    public function down(): void
    {
        Schema::table(self::TABLE, function (Blueprint $table): void {
            foreach (self::LISTS as $field) {
                $table->json($field)->nullable();
            }
            $table->text('server_url')->nullable();
        });
    }
};
