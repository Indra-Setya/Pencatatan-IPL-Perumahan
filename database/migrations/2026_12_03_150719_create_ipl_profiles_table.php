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
        Schema::create('ipl_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('property_name', 120)->default('Rumah Pribadi');
            $table->string('unit_label', 64)->nullable();
            $table->unsignedBigInteger('monthly_fee')->default(250000);
            $table->unsignedTinyInteger('due_day')->default(10);
            $table->string('start_billing_month', 7);
            $table->string('last_paid_month', 7)->nullable();
            $table->string('management_name', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ipl_profiles');
    }
};
