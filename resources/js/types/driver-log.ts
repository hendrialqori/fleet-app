// Bentuk data log aktivitas pengemudi (lihat App\Http\Controllers\DriverLog\DriverLogController)

export type DriverLog = {
    id: number;
    created_at: string; // ISO datetime, waktu kegiatan (upload pertama hari itu)
    updated_at: string; // ISO datetime, perubahan terakhir (mis. foto ditambah/diganti)
    // ISO datetime, waktu foto nota BBM terakhir diunggah; null jika belum ada nota
    fuel_receipt_uploaded_at: string | null;
    // null jika pengemudinya sudah dihapus
    driver_name: string | null;
    // null jika kendaraannya sudah dihapus
    plate_number: string | null;
    // true = mengisi BBM (ada foto nota BBM)
    refueled: boolean;
    // URL foto bukti ukuran asli (pratinjau & detail); null jika tidak diunggah
    photos: LogPhotoUrls;
    // URL thumbnail kecil untuk tabel (foto asli jika thumbnail belum dibuat); null jika tidak diunggah
    thumbnails: LogPhotoUrls;
};

export type LogPhotoUrls = {
    fuel_from_zero: string | null;
    odometer_start: string | null;
    odometer_end: string | null;
    fuel_receipt: string | null;
};
