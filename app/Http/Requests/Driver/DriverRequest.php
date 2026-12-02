<?php

namespace App\Http\Requests\Driver;

use App\Models\Driver;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DriverRequest extends FormRequest
{
    /**
     * Username driver: huruf kecil, angka, titik, "-" atau "_" tanpa spasi.
     */
    public const USERNAME_PATTERN = '/^[a-z0-9._-]+$/';

    /**
     * Ukuran maksimal foto dalam kilobyte.
     */
    public const MAX_PHOTO_KB = 2048;

    /**
     * Dipakai untuk tambah dan edit driver. Saat edit, password boleh kosong (tidak diubah).
     * Foto dikirim sebagai file (multipart); remove_photo menghapus foto lama saat edit.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $driver = $this->route('driver');

        return [
            'username' => [
                'required',
                'string',
                'max:50',
                'regex:'.self::USERNAME_PATTERN,
                Rule::unique(Driver::class)->ignore($driver?->id),
            ],
            'fullname' => ['required', 'string', 'max:255'],
            // Boleh tidak dikirim: driver baru memakai default kolom ("driver"), saat edit tidak diubah
            'position' => ['sometimes', 'required', Rule::in(array_keys(Driver::POSITIONS))],
            'password' => [$driver ? 'nullable' : 'required', 'string', 'min:8'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KB],
            'remove_photo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.regex' => 'Username hanya boleh huruf kecil, angka, titik, "-" atau "_" tanpa spasi.',
            'username.unique' => 'Username sudah dipakai driver lain.',
            'fullname.required' => 'Nama lengkap wajib diisi.',
            'fullname.max' => 'Nama lengkap maksimal 255 karakter.',
            'position.required' => 'Jabatan wajib dipilih.',
            'position.in' => 'Jabatan tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'photo.image' => 'Foto harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
