<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Dealer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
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
            'name' => fake()->unique()->words(3, true),
            'status' => 'successful',
            'auto_complete' => fake()->boolean(),
            'what_field' => 'Reminder Category',
        ];
    }
}
