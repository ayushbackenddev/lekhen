<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\LostAndFound>
 */
class LostAndFoundFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
                'from_user_id' => null,
                'item_name' => fake()->word(),
                'description' => fake()->sentence(),
                'location' => fake()->address(),
                'image' => null,
                'lat' => fake()->latitude(),
                'lng' => fake()->longitude(),
        ];
    }
}
