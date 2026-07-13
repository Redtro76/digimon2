<?php

namespace Database\Factories;

use App\Models\Dealer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Dealer>
 */
class DealerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'name' => $name,
            'acronym' => Str::of($name)
                ->explode(' ')
                ->map(fn (string $word): string => Str::substr($word, 0, 1))
                ->implode(''),
            'slug' => Str::slug($name).'-'.fake()->unique()->bothify('###'),
        ];
    }
}
