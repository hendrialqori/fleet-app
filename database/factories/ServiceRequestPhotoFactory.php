<?php

namespace Database\Factories;

use App\Models\ServiceRequest;
use App\Models\ServiceRequestPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ServiceRequestPhoto>
 */
class ServiceRequestPhotoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_request_id' => ServiceRequest::factory(),
            'type' => ServiceRequestPhoto::TYPE_DOCUMENTATION,
            // Hanya path; file-nya tidak dibuat (pakai Storage::fake + upload jika test butuh file)
            'path' => ServiceRequestPhoto::DIRECTORY.'/'.now()->format('Y-m').'/'.Str::random(40).'.webp',
        ];
    }

    public function proof(): static
    {
        return $this->state(fn () => ['type' => ServiceRequestPhoto::TYPE_PROOF]);
    }
}
