<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\ServiceRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Tolak pengajuan service dari admin app (permission service-requests:approve di route, izin memutuskan pengajuan).
 * Pengajuan yang sudah diputuskan (mis. oleh supervisor di PWA) ditolak dengan error "service_request".
 */
class AdminRejectServiceRequestRequest extends FormRequest
{
    use ValidatesRejectionReason;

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

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var ServiceRequest $serviceRequest */
                $serviceRequest = $this->route('serviceRequest');

                if (! $serviceRequest->isPending()) {
                    $validator->errors()->add('service_request', $serviceRequest->alreadyDecidedMessage());
                }
            },
        ];
    }
}
