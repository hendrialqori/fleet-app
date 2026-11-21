<?php

namespace App\Http\Requests\DriverLog;

use App\Models\DriverLog;
use App\Support\PlateNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Tambah log aktivitas baru dari admin, untuk pengemudi yang mengalami kendala saat upload di PWA.
 * Satu log per pengemudi per hari: jika pengemudi sudah punya log pada tanggal itu, permintaan ditolak
 * dan fotonya diganti lewat aksi Ubah (UpdateDriverLogRequest).
 */
class StoreDriverLogRequest extends FormRequest
{
    use HandlesDriverLogPhotos;

    /**
     * Format waktu dari input datetime-local, contoh "2026-11-20T14:30".
     */
    public const LOGGED_AT_FORMAT = 'Y-m-d\TH:i';

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'driver_id' => ['required', 'integer', Rule::exists('drivers', 'id')],
            'logged_at' => ['required', 'date_format:'.self::LOGGED_AT_FORMAT, 'before_or_equal:now'],
            'plate_number' => ['required', 'string', 'regex:'.PlateNumber::PATTERN, Rule::exists('vehicles', 'plate_number')],
            ...$this->photoRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'driver_id.required' => 'Pengemudi wajib dipilih.',
            'driver_id.exists' => 'Pengemudi tidak ditemukan.',
            'logged_at.required' => 'Waktu wajib diisi.',
            'logged_at.date_format' => 'Format waktu tidak valid.',
            'logged_at.before_or_equal' => 'Waktu tidak boleh di masa depan.',
            'plate_number.required' => 'No polisi wajib dipilih.',
            'plate_number.regex' => 'Format no polisi tidak valid. Contoh: KB 8082 CG.',
            'plate_number.exists' => 'No polisi tidak terdaftar sebagai kendaraan.',
            ...$this->photoMessages(),
        ];
    }

    /**
     * Tolak jika pengemudi sudah punya log pada tanggal itu (satu log per pengemudi per hari).
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['driver_id', 'logged_at'])) {
                    return;
                }

                $date = Carbon::createFromFormat(self::LOGGED_AT_FORMAT, $this->input('logged_at'))->toDateString();

                if (DriverLog::query()->forDriverOn((int) $this->input('driver_id'), $date)->exists()) {
                    $validator->errors()->add(
                        'logged_at',
                        'Pengemudi ini sudah punya log pada tanggal tersebut. Gunakan aksi Ubah pada log itu untuk mengganti fotonya.',
                    );
                }
            },
        ];
    }

    /**
     * Waktu kegiatan yang sudah divalidasi (menjadi created_at log), dalam zona waktu aplikasi.
     */
    public function loggedAt(): Carbon
    {
        return Carbon::createFromFormat(self::LOGGED_AT_FORMAT, $this->validated('logged_at'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('plate_number'))) {
            $this->merge(['plate_number' => PlateNumber::normalize($this->input('plate_number'))]);
        }
    }
}
