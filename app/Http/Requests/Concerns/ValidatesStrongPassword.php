<?php

namespace App\Http\Requests\Concerns;

/**
 * Aturan password akun admin (users): minimal 8 karakter, 1 huruf besar, 1 karakter spesial.
 * Sama dengan PASSWORD_RULES di resources/js/lib/password.ts. Dipakai form user dan Pengaturan > Profil.
 */
trait ValidatesStrongPassword
{
    /**
     * @return list<string>
     */
    protected function strongPasswordRules(): array
    {
        return ['string', 'min:8', 'regex:/[A-Z]/', 'regex:/[^A-Za-z0-9]/'];
    }

    /**
     * @return array<string, string>
     */
    protected function strongPasswordMessages(string $field = 'password'): array
    {
        return [
            "{$field}.min" => 'Password minimal 8 karakter.',
            "{$field}.regex" => 'Password harus mengandung minimal 1 huruf besar dan 1 karakter spesial.',
        ];
    }
}
