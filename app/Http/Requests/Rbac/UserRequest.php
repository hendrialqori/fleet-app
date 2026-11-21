<?php

namespace App\Http\Requests\Rbac;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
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
            // Sama dengan PASSWORD_RULES di pages/users/schema/user.ts: minimal 8 karakter, karakter spesial, huruf besar
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'regex:/[A-Z]/', 'regex:/[^A-Za-z0-9]/'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'distinct', Rule::exists('roles', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.min' => 'Password minimal 8 karakter.',
            'password.regex' => 'Password harus mengandung minimal 1 huruf besar dan 1 karakter spesial.',
        ];
    }
}
