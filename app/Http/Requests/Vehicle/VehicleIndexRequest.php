<?php

namespace App\Http\Requests\Vehicle;

use App\Http\Requests\Concerns\ReadsListFilters;
use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Daftar kendaraan (Master Data > Kendaraan): filter & pagination di server.
 */
class VehicleIndexRequest extends FormRequest
{
    use ReadsListFilters;

    /**
     * Nilai filter lokasi selain id lokasi: semua lokasi, atau kendaraan tanpa lokasi.
     */
    public const ALL_LOCATIONS = 'all';

    public const NO_LOCATION = 'none';

    /**
     * Filter dari query string tidak divalidasi ketat; nilai yang tidak dikenal diabaikan di filters().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Filter yang sudah dibersihkan dari ?q=&location= (location = "all", "none", atau id lokasi yang ada).
     *
     * @return array{q: string, location: string}
     */
    public function filters(): array
    {
        $location = $this->query('location');
        $isKnown = $location === self::NO_LOCATION
            || (is_string($location) && ctype_digit($location) && Location::whereKey((int) $location)->exists());

        return [
            'q' => $this->searchParam(),
            'location' => $isKnown ? $location : self::ALL_LOCATIONS,
        ];
    }
}
