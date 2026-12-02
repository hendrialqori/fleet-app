<?php

namespace App\Http\Requests\ServiceRequest;

use Illuminate\Support\Carbon;

/**
 * "Isi jam pulang & selesaikan": hanya pengaju, setelah di-approve dan sebelum selesai.
 * Jam pulang berupa tanggal + jam karena kendaraan bisa menginap di bengkel.
 */
class CompleteServiceRequestRequest extends ServiceRequestActionRequest
{
    public const RETURNED_AT_FORMAT = 'Y-m-d H:i';

    protected function action(): string
    {
        return 'complete';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $serviceRequest = $this->serviceRequest();
        // Tidak boleh sebelum jam pergi, atau sebelum tanggal service jika jam pergi kosong
        $earliest = $serviceRequest->departed_at ?? $serviceRequest->service_date->copy()->startOfDay();

        return [
            'returned_at' => [
                'required',
                'date_format:'.self::RETURNED_AT_FORMAT,
                'after_or_equal:'.$earliest->format(self::RETURNED_AT_FORMAT),
                'before_or_equal:now',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'returned_at.required' => 'Jam pulang wajib diisi.',
            'returned_at.date_format' => 'Format jam pulang tidak valid.',
            'returned_at.after_or_equal' => 'Jam pulang tidak boleh sebelum jam pergi atau tanggal service.',
            'returned_at.before_or_equal' => 'Jam pulang tidak boleh di masa depan.',
        ];
    }

    public function returnedAt(): Carbon
    {
        return Carbon::createFromFormat(self::RETURNED_AT_FORMAT, $this->validated('returned_at'))->startOfMinute();
    }
}
