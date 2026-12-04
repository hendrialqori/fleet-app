<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Approve pengajuan service dari admin app (permission service-requests:approve di route).
 * Pengajuan yang sudah diputuskan (di-approve atau ditolak, mis. oleh supervisor di PWA) ditolak dengan error "service_request".
 */
class AdminApproveServiceRequestRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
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
