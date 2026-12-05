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
        Schema::table('cluster_settings', function (Blueprint $table) {
            $table->boolean('public_transparency_enabled')->default(true)->after('chairman_rt2_name');
            $table->string('public_token', 32)->nullable()->unique()->after('public_transparency_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cluster_settings', function (Blueprint $table) {
            $table->dropUnique(['public_token']);
            $table->dropColumn(['public_transparency_enabled', 'public_token']);
        });
    }
};
