<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plugins', function (Blueprint $table) {
            $table->longText('config')->nullable();
            $table->string('runtime_status')->nullable();
            $table->unsignedBigInteger('active_task_id')->nullable();
            $table->unsignedBigInteger('last_task_id')->nullable();
            $table->uuid('project_key')->nullable()->unique();
        });
        Schema::create('plugin_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plugin_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->string('action');
            $table->string('status')->default('queued');
            $table->longText('settings')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_tasks');
        Schema::table('plugins', function (Blueprint $table) {
            $table->dropUnique(['project_key']);
            $table->dropColumn(['config', 'runtime_status', 'active_task_id', 'last_task_id', 'project_key']);
        });
    }
};
