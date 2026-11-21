<?php

namespace App\Http\Requests\Location;

use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Hapus lokasi cabang: ditolak selama masih ada kendaraan di lokasi itu,
 * agar kendaraan tidak kehilangan lokasinya diam-diam.
 */
class DeleteLocationRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Location $location */
                $location = $this->route('location');
                $count = $location->vehicles()->count();

                if ($count > 0) {
                    $validator->errors()->add(
                        'location',
                        "Lokasi ini masih dipakai {$count} kendaraan. Pindahkan kendaraannya ke lokasi lain terlebih dahulu.",
                    );
                }
            },
        ];
    }
}
