<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ipl_payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('discount_amount')->default(0)->after('amount');
            $table->unsignedBigInteger('extra_fund_amount')->default(0)->after('discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('ipl_payments', function (Blueprint $table): void {
            $table->dropColumn([
                'discount_amount',
                'extra_fund_amount',
            ]);
        });
    }
};
