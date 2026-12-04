<?php

namespace Database\Factories;

use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRequest>
 */
class ServiceRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'plate_number' => fn (array $attributes) => Vehicle::find($attributes['vehicle_id'])?->plate_number ?? 'KB 1234 AB',
            'driver_id' => Driver::factory(),
            'service_date' => today(),
            'departed_at' => null,
            'workshop_name' => 'Bengkel Maju Motor',
            'complaint' => 'Roda depan kiri bunyi saat belok.',
            'service_types' => ['ganti-oli'],
        ];
    }

    /**
     * Sudah di-approve oleh supervisor-driver.
     */
    public function approved(?Driver $approver = null): static
    {
        return $this->state(function () use ($approver) {
            $approver ??= Driver::factory()->supervisor()->create();

            return [
                'approved_at' => now(),
                'approved_by_driver_id' => $approver->id,
                'approver_name' => $approver->fullname,
                'approver_role' => ServiceRequest::APPROVER_SUPERVISOR,
            ];
        });
    }

    /**
     * Ditolak oleh supervisor-driver (final).
     */
    public function rejected(?Driver $rejector = null, string $reason = 'Mohon ajukan ke bengkel rekanan.'): static
    {
        return $this->state(function () use ($rejector, $reason) {
            $rejector ??= Driver::factory()->supervisor()->create();

            return [
                'rejected_at' => now(),
                'rejection_reason' => $reason,
                'rejected_by_driver_id' => $rejector->id,
                'rejector_name' => $rejector->fullname,
                'rejector_role' => ServiceRequest::APPROVER_SUPERVISOR,
            ];
        });
    }

    /**
     * Sudah di-approve dan selesai.
     */
    public function completed(): static
    {
        return $this->approved()->state(fn () => [
            'returned_at' => now(),
            'completed_at' => now(),
        ]);
    }
}
