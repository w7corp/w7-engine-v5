<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TYPES = [
        'wechat' => ['official', 'miniapp'],
        'douyin' => ['miniapp', 'minigame', 'livegame'],
        'kuaishou' => ['miniapp', 'minigame', 'livegame'],
    ];

    private const DOMAINS = ['request_domains', 'socket_domains', 'upload_file_domains', 'download_file_domains', 'udp_domains'];

    public function up(): void
    {
        if (DB::table('platforms')->whereNotNull('config')->exists()) {
            throw new RuntimeException('存在旧扩展配置，请先迁移这些配置。');
        }
        $count = 0;
        foreach (self::TYPES as $vendor => $types) {
            foreach ($types as $type) {
                $name = "platform_{$vendor}_{$type}";
                Schema::create($name, function (Blueprint $table) use ($type): void {
                    $table->foreignId('platform_id')->primary()->constrained('platforms')->cascadeOnDelete();
                    $table->text('app_secret');
                    if ($type === 'miniapp') {
                        foreach (self::DOMAINS as $column) {
                            $table->json($column)->nullable();
                        }
                        $table->text('server_url')->nullable();
                        $table->text('token')->nullable();
                        $table->text('encoding_aes_key')->nullable();
                    }
                });
                $source = DB::table('platforms')->where(compact('vendor', 'type'))->select('id', 'app_secret');
                DB::table($name)->insertUsing(['platform_id', 'app_secret'], $source);
                $count += DB::table($name)->join('platforms', 'platforms.id', '=', 'platform_id')
                    ->whereColumn('platforms.app_secret', "$name.app_secret")->count();
            }
        }
        if ($count !== DB::table('platforms')->count()) {
            throw new RuntimeException('平台凭证迁移校验失败，旧列已保留。');
        }
        Schema::table('platforms', function (Blueprint $table): void {
            $table->dropColumn(['app_secret', 'config']);
        });
    }

    public function down(): void
    {
        foreach (array_keys(self::TYPES) as $vendor) {
            $extra = DB::table("platform_{$vendor}_miniapp");
            foreach ([...self::DOMAINS, 'server_url', 'token', 'encoding_aes_key'] as $column) {
                $extra->orWhereNotNull($column);
            }
            if ($extra->exists()) {
                throw new RuntimeException('回滚会丢失小程序配置，请先备份并清空扩展字段。');
            }
        }
        Schema::table('platforms', function (Blueprint $table): void {
            $table->text('app_secret')->nullable();
            $table->text('config')->nullable();
        });
        foreach (self::TYPES as $vendor => $types) {
            foreach ($types as $type) {
                $name = "platform_{$vendor}_{$type}";
                DB::table('platforms')->where(compact('vendor', 'type'))->update([
                    'app_secret' => DB::table($name)->select('app_secret')->whereColumn('platform_id', 'platforms.id'),
                ]);
            }
        }
        Schema::table('platforms', function (Blueprint $table): void {
            $table->text('app_secret')->nullable(false)->change();
        });
        foreach (self::TYPES as $vendor => $types) {
            foreach ($types as $type) {
                Schema::drop("platform_{$vendor}_{$type}");
            }
        }
    }
};
