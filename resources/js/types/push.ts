// Perangkat (browser) yang berlangganan notifikasi, dikirim App\Http\Controllers\Settings\SettingsController
export type PushDevice = {
    id: number;
    endpoint: string;
    // Contoh "Chrome di Windows"
    label: string;
    created_at: string;
    // Terakhir diperbarui (berlangganan ulang / sinkron)
    updated_at: string;
};
