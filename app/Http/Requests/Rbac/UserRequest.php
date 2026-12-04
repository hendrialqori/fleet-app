<?php

namespace App\Http\Requests\Rbac;

use App\Http\Requests\Concerns\ValidatesStrongPassword;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    use ValidatesStrongPassword;

    /**
     * Dipakai untuk tambah dan edit user. Saat edit, password boleh kosong (tidak diubah).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                // "filter" menolak alamat tanpa domain lengkap (mis. dewi@pb1), sama seperti validasi di form
                'email:rfc,filter',
                'max:255',
                Rule::unique(User::class)->ignore($user?->id),
            ],
            'password' => [$user ? 'nullable' : 'required', ...$this->strongPasswordRules()],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'distinct', Rule::exists('roles', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->strongPasswordMessages();
    }
}
