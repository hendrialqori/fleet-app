<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\ServiceRequest;

/**
 * Alasan penolakan pengajuan, sama untuk PWA dan admin app.
 */
trait ValidatesRejectionReason
{
    /**
     * @return array<string, list<string>>
     */
    protected function reasonRules(): array
    {
        return ['reason' => ['required', 'string', 'max:'.ServiceRequest::REJECTION_REASON_MAX]];
    }

    /**
     * @return array<string, string>
     */
    protected function reasonMessages(): array
    {
        return [
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.max' => 'Alasan penolakan maksimal '.ServiceRequest::REJECTION_REASON_MAX.' karakter.',
        ];
    }

    public function reason(): string
    {
        return trim((string) $this->validated('reason'));
    }
}
