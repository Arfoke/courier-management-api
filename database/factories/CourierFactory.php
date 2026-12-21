<?php

namespace Database\Factories;

use App\Models\Courier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Courier>
 */
class CourierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->unique()->phoneNumber(),
            'email' => fake()->unique()->safeEmail(),
            'vehicle_type' => fake()->randomElement(['Motorcycle', 'Car', 'Bicycle']),
            'license_plate' => fake()->unique()->bothify('?? #### ??'),
            'level' => fake()->numberBetween(1, 5),
            'is_active' => true,
        ];
    }
}
