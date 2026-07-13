<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceCallAttempt>
 */
class ServiceCallAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = fake()->dateTimeBetween('-1 hour', '-10 minutes');

        return [
            'service_id' => Service::factory(),
            'mras_user_id' => User::factory(),
            'started_at' => $startedAt,
            'ended_at' => fake()->dateTimeBetween($startedAt, 'now'),
            'attempt' => 1,
            'start_call_date' => $startedAt,
            'end_call_date' => fake()->dateTimeBetween($startedAt, 'now'),
            'is_final' => false,
            'call_result' => 'successful',
            'category_id' => Category::factory([
                'status' => 'successful',
            ]),
            'call_back_or_schedule_date' => null,
            'remarks' => fake()->optional()->sentence(),
        ];
    }
}
