<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('platform_wechat_miniapp', function (Blueprint $table) {
            $table->string('original_id', 100)->nullable();
            $table->json('ip_whitelist')->nullable();
            $table->json('tcp_domains')->nullable();
            $table->json('dns_prefetch_domains')->nullable();
            $table->json('preconnect_domains')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('platform_wechat_miniapp', function (Blueprint $table) {
            $table->dropColumn(['original_id', 'ip_whitelist', 'tcp_domains', 'dns_prefetch_domains', 'preconnect_domains']);
        });
    }
};
