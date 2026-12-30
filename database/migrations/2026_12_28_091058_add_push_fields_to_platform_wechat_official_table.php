<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('platform_wechat_official', function (Blueprint $table) {
            $table->string('original_id', 100)->nullable();
            $table->text('token')->nullable();
            $table->text('encoding_aes_key')->nullable();
        });
        foreach (DB::table('platform_wechat_official')->select('platform_id')->lazyById(100, 'platform_id') as $row) {
            DB::table('platform_wechat_official')->where('platform_id', $row->platform_id)->update([
                'token' => Crypt::encryptString(Str::random(32)),
                'encoding_aes_key' => Crypt::encryptString(Str::random(43)),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('platform_wechat_official', function (Blueprint $table) {
            $table->dropColumn(['original_id', 'token', 'encoding_aes_key']);
        });
    }
};
