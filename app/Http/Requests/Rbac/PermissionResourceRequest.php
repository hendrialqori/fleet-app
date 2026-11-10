<?php

namespace App\Http\Requests\Rbac;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Resource beserta action-nya. Setiap action menjadi satu baris di tabel permissions.
 */
class PermissionResourceRequest extends FormRequest
{
    /**
     * Huruf kecil tanpa spasi; angka, "-" dan "_" boleh dipakai sebagai pemisah.
     */
    public const IDENTIFIER_PATTERN = '/^[a-z0-9_-]+$/';

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Nama resource lama saat edit (parameter route), boleh dipakai lagi oleh resource itu sendiri
        $current = $this->route('resource');

        return [
            'resource' => [
                'required',
                'string',
                'max:255',
                'regex:'.self::IDENTIFIER_PATTERN,
                Rule::unique('permissions', 'resource')->when(
                    $current !== null,
                    fn ($rule) => $rule->where(fn ($query) => $query->where('resource', '!=', $current)),
                ),
            ],
            'actions' => ['required', 'array', 'min:1'],
            'actions.*' => ['required', 'string', 'max:255', 'distinct', 'regex:'.self::IDENTIFIER_PATTERN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'resource.regex' => 'Nama resource hanya boleh berisi huruf kecil, angka, - atau _ tanpa spasi.',
            'resource.unique' => 'Nama resource sudah dipakai.',
            'actions.required' => 'Pilih minimal satu action.',
            'actions.*.regex' => 'Action hanya boleh berisi huruf kecil, angka, - atau _ tanpa spasi.',
        ];
    }
}
