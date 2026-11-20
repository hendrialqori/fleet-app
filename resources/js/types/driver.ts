// Bentuk data driver yang dikirim server (lihat App\Http\Controllers\Driver\DriverController)

export type Driver = {
    id: number;
    username: string;
    fullname: string;
    password: string; // plain text
    verified_at: string | null; // ISO datetime; null = belum aktif
    photo_url: string | null;
    created_at: string | null; // ISO datetime
};
