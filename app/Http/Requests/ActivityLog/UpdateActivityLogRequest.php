<?php

namespace App\Http\Requests\ActivityLog;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Ubah log aktivitas dari admin: hanya mengganti/mengisi foto. Pengemudi, no polisi,
 * dan waktu log tidak bisa diubah (dikirim pun diabaikan).
 */
class UpdateActivityLogRequest extends FormRequest
{
    use HandlesActivityLogPhotos;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->photoRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->photoMessages();
    }

    /**
     * Tanpa foto baru tidak ada yang diubah, jadi ditolak.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->photos() === []) {
                    $validator->errors()->add('photos', 'Pilih minimal satu foto untuk diganti.');
                }
            },
        ];
    }
}
