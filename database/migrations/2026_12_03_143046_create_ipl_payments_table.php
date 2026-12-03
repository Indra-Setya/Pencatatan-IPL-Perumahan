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
        Schema::create('ipl_payments', function (Blueprint $table): void {
            $table->id();
            $table->string('receipt_number', 40)->unique();
            $table->string('billing_month', 7)->unique();
            $table->unsignedBigInteger('amount');
            $table->date('paid_at')->index();
            $table->string('payment_method', 40);
            $table->string('reference_code', 80)->nullable();
            $table->boolean('is_initial_sync')->default(false);
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ipl_payments');
    }
};
