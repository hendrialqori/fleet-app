// Bentuk data log aktivitas pengemudi.
// TODO: sesuaikan dengan props dari controller saat endpoint log aktivitas tersedia.

export type ActivityLog = {
    id: number;
    recorded_at: string; // ISO datetime
    plate_number: string;
    // true = pengemudi mengisi BBM pada aktivitas ini
    refueled: boolean;
    // URL foto bukti; null jika tidak diunggah
    photos: {
        fuel_from_zero: string | null;
        odometer_start: string | null;
        odometer_end: string | null;
        fuel_receipt: string | null;
    };
};
