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
        Schema::create('platforms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('vendor', 30);
            $table->string('type', 50);
            $table->string('logo')->nullable();
            $table->string('app_id', 191);
            $table->text('app_secret');
            $table->text('config')->nullable();
            $table->boolean('status')->default(true);
            $table->string('remark', 500)->nullable();
            $table->timestamps();
            $table->unique(['vendor', 'type', 'app_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platforms');
    }
};
