<?php

namespace Database\Factories;

use App\Models\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Driver>
 */
class DriverFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'fullname' => strtoupper(fake()->name()),
            'position' => Driver::DEFAULT_POSITION,
            'verified_at' => now(),
            'password' => 'password',
            'photo' => null,
        ];
    }

    /**
     * Driver dengan jabatan supervisor driver.
     */
    public function supervisor(): static
    {
        return $this->state(fn (array $attributes) => [
            'position' => 'supervisor-driver',
        ]);
    }

    /**
     * Driver yang belum diverifikasi (belum aktif).
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'verified_at' => null,
        ]);
    }
}
