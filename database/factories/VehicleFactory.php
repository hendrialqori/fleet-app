<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plate_number' => fake()->unique()->regexify('KB [1-9][0-9]{3} [A-Z]{2}'),
            'brand_model' => fake()->randomElement(['Mitsubishi FE 71 N 4X2 MT', 'Toyota Dyna 110 ET', 'Isuzu NMR 71', 'Hino 135 HD']),
        ];
    }
}
