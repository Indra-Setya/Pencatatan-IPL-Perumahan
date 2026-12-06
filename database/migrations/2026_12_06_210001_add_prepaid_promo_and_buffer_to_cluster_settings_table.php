<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cluster_settings', function (Blueprint $table): void {
            $table->unsignedSmallInteger('promo_6m_discount_percent')->default(5)->after('public_token');
            $table->unsignedSmallInteger('promo_12m_free_months')->default(1)->after('promo_6m_discount_percent');
            $table->unsignedBigInteger('operational_buffer_amount')->default(0)->after('promo_12m_free_months');
        });
    }

    public function down(): void
    {
        Schema::table('cluster_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'promo_6m_discount_percent',
                'promo_12m_free_months',
                'operational_buffer_amount',
            ]);
        });
    }
};
