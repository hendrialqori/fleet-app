<?php

namespace Database\Factories;

use App\Models\Driver;
use App\Models\DriverLog;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DriverLog>
 */
class DriverLogFactory extends Factory
{
    /**
     * Log tanpa nota BBM (tidak mengisi) dengan foto odometer akhir.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'driver_id' => Driver::factory(),
            // Waktu kegiatan (upload pertama); updated_at mengikutinya, juga saat created_at diisi manual di test
            'created_at' => fake()->dateTimeBetween('-1 month'),
            'updated_at' => fn (array $attributes) => $attributes['created_at'],
            'vehicle_id' => Vehicle::factory(),
            'fuel_from_zero_photo' => null,
            'odometer_start_photo' => null,
            'odometer_end_photo' => DriverLog::DIRECTORY.'/'.fake()->uuid().'.jpg',
            'fuel_receipt_photo' => null,
        ];
    }

    /**
     * Log dengan foto nota BBM (mengisi).
     */
    public function refueled(): static
    {
        return $this->state(fn (array $attributes) => [
            'fuel_receipt_photo' => DriverLog::DIRECTORY.'/'.fake()->uuid().'.jpg',
            'fuel_receipt_uploaded_at' => $attributes['created_at'],
        ]);
    }
}
