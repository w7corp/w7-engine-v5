<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'platform_kuaishou_miniapp';

    private const DOMAINS = ['request_domains', 'socket_domains', 'upload_file_domains', 'download_file_domains', 'udp_domains'];

    private const LEGACY = ['server_url', 'token', 'encoding_aes_key'];

    public function up(): void
    {
        foreach (DB::table(self::TABLE)->lazyById(100, 'platform_id') as $row) {
            foreach ([...self::DOMAINS, ...self::LEGACY] as $column) {
                if (! in_array($row->$column, [null, '', '[]'], true)) {
                    throw new RuntimeException('快手小程序存在旧配置，请先备份并清理后再迁移。');
                }
            }
        }
        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->dropColumn([...self::DOMAINS, ...self::LEGACY]);
        });
    }

    public function down(): void
    {
        Schema::table(self::TABLE, function (Blueprint $table): void {
            foreach (self::DOMAINS as $column) {
                $table->json($column)->nullable();
            }
            foreach (self::LEGACY as $column) {
                $table->text($column)->nullable();
            }
        });
    }
};
