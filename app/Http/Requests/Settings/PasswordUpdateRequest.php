<?php

namespace App\Http\Requests\Settings;

use App\Http\Requests\Concerns\ValidatesStrongPassword;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Pengaturan > Profil: user mengganti password-nya sendiri dengan memasukkan password lama.
 * Aturan password baru sama dengan form user (ValidatesStrongPassword).
 * Password lama yang salah dihitung per user; setelah MAX_ATTEMPTS kali, permintaan ditolak sementara
 * dengan pesan di field password lama (seperti login, bukan halaman 429).
 */
class PasswordUpdateRequest extends FormRequest
{
    use ValidatesStrongPassword;

    public const MAX_ATTEMPTS = 5;

    /**
     * Lama penolakan setelah terlalu banyak percobaan (detik).
     */
    public const DECAY_SECONDS = 60;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', ...$this->strongPasswordRules(), 'confirmed', 'different:current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Password lama wajib diisi.',
            'current_password.current_password' => 'Password lama tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama dengan password baru.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
            ...$this->strongPasswordMessages(),
        ];
    }

    /**
     * Hitung password lama yang salah.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('current_password') && $this->filled('current_password')) {
                    RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);
                }
            },
        ];
    }

    /**
     * Dipanggil controller setelah password berhasil diganti.
     */
    public function clearRateLimit(): void
    {
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Tolak sebelum validasi bila sudah terlalu banyak percobaan, agar password lama tidak bisa ditebak berulang-ulang.
     *
     * @throws ValidationException
     */
    protected function prepareForValidation(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'current_password' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
        ]);
    }

    private function throttleKey(): string
    {
        return 'settings-password|'.$this->user()->getAuthIdentifier();
    }
}
