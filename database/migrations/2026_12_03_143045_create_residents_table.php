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
        Schema::create('residents', function (Blueprint $table): void {
            $table->id();
            $table->string('unit_code', 32)->unique();
            $table->string('block', 64)->index();
            $table->string('name', 120);
            $table->string('phone', 32)->nullable();
            $table->unsignedBigInteger('monthly_fee');
            $table->string('start_billing_month', 7);
            $table->string('last_paid_month', 7)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('residents');
    }
};
