<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cluster_settings', function (Blueprint $table): void {
            $table->unsignedBigInteger('default_monthly_fee')->default(200000)->after('operational_buffer_amount');
            $table->string('admin_title', 80)->default('Admin IPL')->after('admin_name');
            $table->string('chairman_rt1_title', 80)->default('Ketua RT 001')->after('chairman_rt1_name');
            $table->string('chairman_rt2_title', 80)->default('Ketua RT 002')->after('chairman_rt2_name');
            $table->string('payment_instruction', 500)->nullable()->after('bank_account_label');
        });
    }

    public function down(): void
    {
        Schema::table('cluster_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'default_monthly_fee',
                'admin_title',
                'chairman_rt1_title',
                'chairman_rt2_title',
                'payment_instruction',
            ]);
        });
    }
};
