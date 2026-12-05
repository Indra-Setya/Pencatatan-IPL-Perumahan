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
        Schema::create('cluster_settings', function (Blueprint $table) {
            $table->id();
            $table->string('cluster_name', 120)->default('Cluster Harmony');
            $table->string('bank_account_label', 160)->nullable();
            $table->bigInteger('opening_cash_balance')->default(0);
            $table->bigInteger('opening_bank_balance')->default(0);
            $table->string('admin_name', 120)->nullable();
            $table->string('chairman_rt1_name', 120)->nullable();
            $table->string('chairman_rt2_name', 120)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cluster_settings');
    }
};
