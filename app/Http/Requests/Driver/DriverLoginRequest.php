<?php

namespace App\Http\Requests\Driver;

use App\Models\Driver;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DriverLoginRequest extends FormRequest
{
    /**
     * Jumlah percobaan login gagal sebelum dikunci sementara.
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];
    }

    /**
     * Cocokkan username & password dengan tabel drivers. Password disimpan plain text,
     * jadi dibandingkan langsung (hash_equals agar waktu perbandingan konstan).
     * Hanya driver yang sudah diaktifkan (verified_at terisi) yang boleh masuk.
     *
     * @throws ValidationException
     */
    public function authenticate(): Driver
    {
        $this->ensureIsNotRateLimited();

        $driver = Driver::firstWhere('username', Str::lower($this->validated('username')));

        if (! $driver || ! hash_equals((string) $driver->password, $this->validated('password'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages(['username' => 'Username atau password salah.']);
        }

        if (! $driver->isVerified()) {
            throw ValidationException::withMessages(['username' => 'Akun belum diaktifkan. Hubungi admin fleet.']);
        }

        RateLimiter::clear($this->throttleKey());

        return $driver;
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'username' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
        ]);
    }

    private function throttleKey(): string
    {
        return 'driver-login|'.Str::transliterate(Str::lower($this->string('username'))).'|'.$this->ip();
    }
}
