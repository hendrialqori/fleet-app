<?php

namespace App\Http\Requests\ServiceRequest;

/**
 * Tolak pengajuan dari PWA: hanya supervisor driver, bukan pengajuannya sendiri, selama belum diputuskan.
 * Penolakan final; alasan wajib.
 */
class RejectServiceRequestRequest extends ServiceRequestActionRequest
{
    use ValidatesRejectionReason;

    protected function action(): string
    {
        return 'reject';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->reasonRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->reasonMessages();
    }
}
