<?php

namespace App\Http\Requests\Rbac;

use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    /**
     * Nama role: huruf kecil tanpa spasi; angka, "-" dan "_" boleh dipakai.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:'.PermissionResourceRequest::IDENTIFIER_PATTERN,
                Rule::unique(Role::class)->ignore($this->route('role')?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Nama role hanya boleh berisi huruf kecil, angka, - atau _ tanpa spasi.',
        ];
    }
}
