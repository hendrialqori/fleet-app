<?php

namespace App\Http\Requests\Location;

use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    /**
     * Panjang maksimal alamat.
     */
    public const MAX_ADDRESS = 1000;

    /**
     * Dipakai untuk tambah dan edit lokasi cabang.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $location = $this->route('location');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Location::class)->ignore($location?->id)],
            'address' => ['nullable', 'string', 'max:'.self::MAX_ADDRESS],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lokasi wajib diisi.',
            'name.max' => 'Nama lokasi maksimal 255 karakter.',
            'name.unique' => 'Nama lokasi sudah terdaftar.',
            'address.max' => 'Alamat maksimal '.self::MAX_ADDRESS.' karakter.',
        ];
    }

    /**
     * Spasi di awal/akhir dibuang agar "Pontianak " tidak lolos sebagai nama berbeda; alamat kosong disimpan null.
     */
    protected function prepareForValidation(): void
    {
        $address = is_string($this->input('address')) ? trim($this->input('address')) : $this->input('address');

        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'address' => $address === '' ? null : $address,
        ]);
    }
}
