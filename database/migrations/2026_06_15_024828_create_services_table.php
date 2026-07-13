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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('customer_number')->nullable()->index();
            $table->string('customer_full_name')->nullable();
            $table->string('customer_provider')->nullable();
            $table->string('customer_phone_number')->nullable();
            $table->text('customer_address')->nullable();
            $table->string('vehicle_model')->nullable();
            $table->string('vehicle_cs_number')->nullable();
            $table->string('vehicle_plate_number')->nullable();
            $table->unsignedInteger('vehicle_mileage')->nullable();
            $table->string('recommended_pm_service')->nullable();
            $table->string('last_service_availed')->nullable();
            $table->string('forecast_status')->nullable()->index();
            $table->string('personal_email')->nullable();
            $table->string('personal_mobile')->nullable();
            $table->string('company_email')->nullable();
            $table->string('company_mobile')->nullable();
            $table->date('forecast_appointment_date')->nullable();
            $table->date('target_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
