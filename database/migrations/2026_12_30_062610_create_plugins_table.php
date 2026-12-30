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
        Schema::create('plugins', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('title');
            $table->string('version', 64);
            $table->text('description');
            $table->json('tags');
            $table->mediumText('logo')->nullable();
            $table->json('manifest');
            $table->mediumText('readme');
            $table->string('package_path')->unique();
            $table->string('install_status')->default('uninstalled');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plugins');
    }
};
