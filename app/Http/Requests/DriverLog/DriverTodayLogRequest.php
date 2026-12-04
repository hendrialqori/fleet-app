<?php

namespace App\Http\Requests\DriverLog;

use App\Models\Driver;
use App\Models\DriverLog;
use App\Support\PlateNumber;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Upload log aktivitas hari ini dari aplikasi PWA (multipart). Foto boleh dikirim bertahap
 * sepanjang hari; setiap panggilan mengisi atau mengganti kotak foto yang dikirim.
 */
class DriverTodayLogRequest extends FormRequest
{
    use HandlesDriverLogPhotos;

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
            // Waktu nota diambil di HP (mis. disimpan di IndexedDB saat tidak ada sinyal), ISO 8601.
            // Tanpa field ini waktu nota = waktu upload di server.
            'fuel_receipt_uploaded_at' => ['nullable', 'date'],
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
            'fuel_receipt_uploaded_at.date' => 'Format waktu nota BBM tidak valid.',
            ...$this->photoMessages(),
        ];
    }

    /**
     * Selisih jam HP dengan server yang masih diterima untuk waktu nota BBM.
     */
    public const CLOCK_TOLERANCE_MINUTES = 5;

    /**
     * Permintaan tanpa no polisi, tanpa foto, dan tanpa waktu nota tidak mengubah apa pun, jadi ditolak.
     * Waktu nota harus hari ini (zona waktu aplikasi) dan tidak di masa depan; tanpa foto nota baru,
     * waktu hanya bisa dikoreksi bila log hari ini sudah punya nota.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->filled('plate_number') && $this->photos() === [] && ! $this->filled('fuel_receipt_uploaded_at')) {
                    $validator->errors()->add('photos', 'Kirim no polisi atau minimal satu foto.');

                    return;
                }

                $receiptAt = $this->fuelReceiptUploadedAt();
                if ($receiptAt === null) {
                    return;
                }

                if ($receiptAt->isAfter(now()->addMinutes(self::CLOCK_TOLERANCE_MINUTES))) {
                    $validator->errors()->add('fuel_receipt_uploaded_at', 'Waktu nota BBM tidak boleh di masa depan.');
                } elseif (! $receiptAt->isSameDay(today())) {
                    $validator->errors()->add('fuel_receipt_uploaded_at', 'Waktu nota BBM harus tanggal hari ini.');
                } elseif (! isset($this->photos()['fuel_receipt']) && ! $this->todayLog()?->fuel_receipt_photo) {
                    $validator->errors()->add('fuel_receipt_uploaded_at', 'Unggah foto nota BBM bersama waktunya.');
                }
            },
        ];
    }

    /**
     * Waktu nota BBM dari HP dalam zona waktu aplikasi, atau null bila tidak dikirim.
     */
    public function fuelReceiptUploadedAt(): ?CarbonInterface
    {
        return $this->filled('fuel_receipt_uploaded_at')
            ? Carbon::parse($this->input('fuel_receipt_uploaded_at'))->setTimezone(config('app.timezone'))
            : null;
    }

    /**
     * Log hari ini milik pengemudi yang login, atau null jika belum ada. Dipanggil oleh aturan validasi,
     * after(), dan controller, jadi hasilnya disimpan agar cukup satu query per request.
     */
    public function todayLog(): ?DriverLog
    {
        if (! $this->todayLogLoaded) {
            /** @var Driver $driver */
            $driver = $this->user('driver');

            $this->todayLog = DriverLog::query()->forDriverOn($driver->id, today())->first();
            $this->todayLogLoaded = true;
        }

        return $this->todayLog;
    }

    private ?DriverLog $todayLog = null;

    private bool $todayLogLoaded = false;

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
