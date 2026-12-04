// Aturan password akun admin, sama dengan App\Http\Requests\Concerns\ValidatesStrongPassword.
// Dipakai form tambah/edit user dan Pengaturan > Profil.

export const MIN_PASSWORD = 8;

// ===== Poin kekuatan password: ketiganya wajib terpenuhi agar bisa disimpan =====

export const PASSWORD_RULES = [
    { key: 'length', label: `Minimal ${MIN_PASSWORD} karakter`, test: (value: string) => value.length >= MIN_PASSWORD },
    { key: 'special', label: 'Mengandung karakter spesial (mis. ! @ # $)', test: (value: string) => /[^A-Za-z0-9]/.test(value) },
    { key: 'uppercase', label: 'Mengandung minimal 1 huruf besar', test: (value: string) => /[A-Z]/.test(value) },
] as const;

export const PASSWORD_NOT_STRONG = `Password harus memenuhi semua poin: minimal ${MIN_PASSWORD} karakter, karakter spesial, dan huruf besar`;

export function isStrongPassword(value: string): boolean {
    return PASSWORD_RULES.every((rule) => rule.test(value));
}

export type PasswordStrength = 'weak' | 'medium' | 'strong' | null;

const STRENGTH_BY_PASSED: PasswordStrength[] = [null, 'weak', 'medium', 'strong'];

/**
 * Dihitung dari jumlah poin yang terpenuhi (urutan tidak berpengaruh):
 * 1 poin = weak, 2 poin = medium, 3 poin = strong, 0 poin = null.
 */
export function passwordStrength(value: string): PasswordStrength {
    const passed = PASSWORD_RULES.filter((rule) => rule.test(value)).length;
    return STRENGTH_BY_PASSED[passed];
}
