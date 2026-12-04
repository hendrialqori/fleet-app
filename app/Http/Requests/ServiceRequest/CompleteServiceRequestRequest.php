<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\ServiceRequestPhoto;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * "Isi jam pulang & selesaikan": hanya pengaju, setelah di-approve dan sebelum selesai, dengan minimal 1 foto bukti service.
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

    /**
     * Minimal satu foto bukti service sebelum menyelesaikan.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->serviceRequest()->photos()->where('type', ServiceRequestPhoto::TYPE_PROOF)->exists()) {
                    $validator->errors()->add('proof_photos', 'Upload minimal 1 foto bukti service sebelum menyelesaikan.');
                }
            },
        ];
    }

    public function returnedAt(): Carbon
    {
        return Carbon::createFromFormat(self::RETURNED_AT_FORMAT, $this->validated('returned_at'))->startOfMinute();
    }
}
