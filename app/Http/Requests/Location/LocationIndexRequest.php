<?php

namespace App\Http\Requests\Location;

use App\Http\Requests\Concerns\ReadsListFilters;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Daftar lokasi (Master Data > Lokasi): pencarian & pagination di server.
 */
class LocationIndexRequest extends FormRequest
{
    use ReadsListFilters;

    /**
     * Filter dari query string tidak divalidasi ketat.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Filter yang sudah dibersihkan dari ?q=
     *
     * @return array{q: string}
     */
    public function filters(): array
    {
        return ['q' => $this->searchParam()];
    }
}
