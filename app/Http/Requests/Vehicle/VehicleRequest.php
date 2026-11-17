<?php

namespace App\Http\Requests\Vehicle;

use App\Models\Vehicle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
{
    /**
     * Format baku nomor polisi: kode wilayah (1-2 huruf), nomor (1-4 angka), dan
     * huruf seri opsional (1-3 huruf), dipisah satu spasi. Contoh "KB 8082 CG", "B 9026 VCF".
     */
    public const PLATE_PATTERN = '/^[A-Z]{1,2} \d{1,4}( [A-Z]{1,3})?$/';

    /**
     * Ukuran maksimal foto dalam kilobyte.
     */
    public const MAX_PHOTO_KB = 2048;

    /**
     * Dipakai untuk tambah dan edit kendaraan.
     * Foto dikirim sebagai file (multipart); remove_photo menghapus foto lama saat edit.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $vehicle = $this->route('vehicle');

        return [
            'plate_number' => [
                'required',
                'string',
                'max:20',
                'regex:'.self::PLATE_PATTERN,
                Rule::unique(Vehicle::class)->ignore($vehicle?->id),
            ],
            'brand_model' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KB],
            'remove_photo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plate_number.required' => 'Nomor polisi wajib diisi.',
            'plate_number.max' => 'Nomor polisi maksimal 20 karakter.',
            'plate_number.regex' => 'Format nomor polisi tidak valid. Contoh: KB 8082 CG.',
            'plate_number.unique' => 'Nomor polisi sudah terdaftar.',
            'brand_model.required' => 'Merek & model wajib diisi.',
            'brand_model.max' => 'Merek & model maksimal 255 karakter.',
            'photo.image' => 'Foto harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }

    /**
     * Rapikan nomor polisi sebelum divalidasi agar penulisan berbeda tidak lolos sebagai duplikat:
     * huruf besar dan spasi dibakukan, contoh "kb8082cg" / "KB  8082 cg" -> "KB 8082 CG".
     */
    protected function prepareForValidation(): void
    {
        if (! is_string($this->input('plate_number'))) {
            return;
        }

        $compact = strtoupper(preg_replace('/\s+/', '', $this->input('plate_number')));
        $plate = preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $compact, $parts)
            ? trim("{$parts[1]} {$parts[2]} {$parts[3]}")
            : $compact;

        $this->merge([
            'plate_number' => $plate,
            'brand_model' => is_string($this->input('brand_model')) ? trim($this->input('brand_model')) : $this->input('brand_model'),
        ]);
    }
}
