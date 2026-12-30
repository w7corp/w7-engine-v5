<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plugins', fn (Blueprint $table) => $table->unsignedSmallInteger('view_port')->nullable());
    }

    public function down(): void
    {
        Schema::table('plugins', fn (Blueprint $table) => $table->dropColumn('view_port'));
    }
};
