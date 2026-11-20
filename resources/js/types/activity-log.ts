// Bentuk data log aktivitas pengemudi (lihat App\Http\Controllers\ActivityLog\ActivityLogController)

export type ActivityLog = {
    id: number;
    recorded_at: string; // ISO datetime, waktu upload pertama hari itu
    // null jika pengemudinya sudah dihapus
    driver_name: string | null;
    // null jika kendaraannya sudah dihapus
    plate_number: string | null;
    // true = mengisi BBM (ada foto nota BBM)
    refueled: boolean;
    // URL foto bukti; null jika tidak diunggah
    photos: {
        fuel_from_zero: string | null;
        odometer_start: string | null;
        odometer_end: string | null;
        fuel_receipt: string | null;
    };
};
