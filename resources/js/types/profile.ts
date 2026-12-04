// Akun user yang login di Pengaturan > Profil (lihat App\Http\Controllers\Settings\ProfileSettingsController)

export type Profile = {
    name: string;
    email: string;
    // Nama role, urut abjad
    roles: string[];
    // ISO datetime akun diaktifkan; null jika belum aktif
    email_verified_at: string | null;
    created_at: string | null;
};
