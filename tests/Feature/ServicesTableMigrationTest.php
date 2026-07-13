<?php

use Illuminate\Support\Facades\Schema;

test('services table has customer vehicle and service fields', function () {
    expect(Schema::hasColumns('services', [
        'dealer_id',
        'assigned_mras_id',
        'customer_number',
        'customer_full_name',
        'customer_provider',
        'customer_phone_number',
        'customer_address',
        'vehicle_model',
        'vehicle_cs_number',
        'vehicle_plate_number',
        'vehicle_mileage',
        'recommended_pm_service',
        'last_service_availed',
        'forecast_status',
        'has_fpm',
        'personal_email',
        'personal_mobile',
        'company_email',
        'company_mobile',
        'forecast_appointment_date',
        'target_date',
        'assigned_date',
    ]))->toBeTrue();
});
