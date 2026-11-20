<?php

namespace App\Http\Requests\ActivityLog;

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Support\PlateNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Upload log aktivitas hari ini dari aplikasi PWA (multipart). Foto boleh dikirim bertahap
 * sepanjang hari; setiap panggilan mengisi atau mengganti kotak foto yang dikirim.
 */
class DriverActivityLogRequest extends FormRequest
{
    use HandlesActivityLogPhotos;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Wajib saat upload pertama hari ini; setelahnya boleh dikirim lagi untuk mengganti kendaraan
            'plate_number' => [
                Rule::requiredIf(fn () => $this->todayLog() === null),
                'nullable',
                'string',
                'regex:'.PlateNumber::PATTERN,
                Rule::exists('vehicles', 'plate_number'),
            ],
            ...$this->photoRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plate_number.required' => 'No polisi wajib diisi untuk upload pertama hari ini.',
            'plate_number.regex' => 'Format no polisi tidak valid. Contoh: KB 8082 CG.',
            'plate_number.exists' => 'No polisi tidak terdaftar sebagai kendaraan.',
            ...$this->photoMessages(),
        ];
    }

    /**
     * Permintaan tanpa no polisi dan tanpa foto tidak mengubah apa pun, jadi ditolak.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->filled('plate_number') && $this->photos() === []) {
                    $validator->errors()->add('photos', 'Kirim no polisi atau minimal satu foto.');
                }
            },
        ];
    }

    /**
     * Log hari ini milik pengemudi yang login, atau null jika belum ada.
     */
    public function todayLog(): ?ActivityLog
    {
        /** @var Driver $driver */
        $driver = $this->user('driver');

        return ActivityLog::query()->forDriverOn($driver->id, today())->first();
    }

    /**
     * No polisi dibakukan seperti di form kendaraan, contoh "kb8082cg" -> "KB 8082 CG".
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('plate_number'))) {
            $this->merge(['plate_number' => PlateNumber::normalize($this->input('plate_number'))]);
        }
    }
}
