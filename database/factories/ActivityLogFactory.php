<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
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
            'recorded_at' => fake()->dateTimeBetween('-1 month'),
            // Tanggal log mengikuti recorded_at (juga saat recorded_at diisi manual di test)
            'log_date' => fn (array $attributes) => Carbon::parse($attributes['recorded_at'])->toDateString(),
            'vehicle_id' => Vehicle::factory(),
            'fuel_from_zero_photo' => null,
            'odometer_start_photo' => null,
            'odometer_end_photo' => ActivityLog::DIRECTORY.'/'.fake()->uuid().'.jpg',
            'fuel_receipt_photo' => null,
        ];
    }

    /**
     * Log dengan foto nota BBM (mengisi).
     */
    public function refueled(): static
    {
        return $this->state(fn (array $attributes) => [
            'fuel_receipt_photo' => ActivityLog::DIRECTORY.'/'.fake()->uuid().'.jpg',
        ]);
    }
}
