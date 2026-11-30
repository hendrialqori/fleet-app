<?php

namespace App\Http\Requests\PushSubscription;

use App\Support\WebPush;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Langganan Web Push dari browser admin, bentuk PushSubscription.toJSON():
 * { endpoint, keys: { p256dh, auth } }.
 */
class StorePushSubscriptionRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:120'],
            'keys.auth' => ['required', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'endpoint.required' => 'Endpoint langganan wajib diisi.',
            'keys.p256dh.required' => 'Kunci langganan wajib diisi.',
            'keys.auth.required' => 'Kunci langganan wajib diisi.',
        ];
    }

    /**
     * Endpoint harus milik layanan push resmi (mencegah server disuruh mengirim ke alamat lain)
     * dan kuncinya berbentuk benar.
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

                if (! WebPush::isValidEndpoint($this->input('endpoint'))) {
                    $validator->errors()->add('endpoint', 'Endpoint langganan tidak berasal dari layanan push yang dikenal.');
                } elseif (! WebPush::isValidKeys($this->input('keys.p256dh'), $this->input('keys.auth'))) {
                    $validator->errors()->add('keys', 'Kunci langganan tidak valid.');
                }
            },
        ];
    }
}
