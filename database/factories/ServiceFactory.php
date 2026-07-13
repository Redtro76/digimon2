<?php

namespace Database\Factories;

use App\Models\Dealer;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dealer_id' => Dealer::factory(),
            'customer_number' => fake()->unique()->numerify('CUST-####'),
            'customer_full_name' => fake()->name(),
            'customer_provider' => fake()->randomElement(['TNT', 'Globe', 'Smart']),
            'customer_phone_number' => fake()->phoneNumber(),
            'customer_address' => fake()->address(),
            'vehicle_model' => fake()->randomElement(['Fortuner 4x2 2.4L V DSL A/T', 'Vios 1.3 XLE CVT', 'Hilux 2.4 G 4x2 A/T']),
            'vehicle_cs_number' => fake()->bothify('??####'),
            'vehicle_plate_number' => strtoupper(fake()->bothify('???####')),
            'vehicle_mileage' => fake()->numberBetween(1_000, 100_000),
            'recommended_pm_service' => fake()->randomElement(['10,000 KM CHECK-UP', '20,000 KM CHECK-UP', '30,000 KM CHECK-UP']),
            'last_service_availed' => fake()->randomElement(['10,000 KM CHECK-UP', '20,000 KM CHECK-UP', '30,000 KM CHECK-UP']),
            'forecast_status' => 'open',
            'has_fpm' => fake()->randomElement([true, false, null]),
            'personal_email' => fake()->safeEmail(),
            'personal_mobile' => fake()->phoneNumber(),
            'company_email' => fake()->companyEmail(),
            'company_mobile' => fake()->phoneNumber(),
            'forecast_appointment_date' => fake()->dateTimeBetween('now', '+30 days'),
            'target_date' => fake()->dateTimeBetween('now', '+30 days'),
            'source' => 'DLR SAP (TMP GENERATED)',
        ];
    }
}
