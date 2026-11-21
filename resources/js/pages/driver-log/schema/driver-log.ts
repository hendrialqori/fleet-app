import { z } from 'zod';

import { createPhotoFileSchema } from '@/lib/photo';

// Aturan sama dengan App\Http\Requests\DriverLog\StoreDriverLogRequest;
// keberadaan pengemudi & no polisi serta waktu "tidak di masa depan" dicek ulang di server.

// HandlesDriverLogPhotos::MAX_PHOTO_KB (5 MB, sama dengan upload dari PWA)
export const MAX_LOG_PHOTO_MB = 5;

const photo = createPhotoFileSchema(MAX_LOG_PHOTO_MB);

export const driverLogSchema = z.object({
    driverId: z.string().min(1, 'Pengemudi wajib dipilih'),
    // Nilai input datetime-local, contoh "2026-11-20T14:30"
    loggedAt: z
        .string()
        .min(1, 'Waktu wajib diisi')
        .refine((value) => new Date(value).getTime() <= Date.now(), 'Waktu tidak boleh di masa depan'),
    plateNumber: z.string().min(1, 'No polisi wajib dipilih'),
    fuel_from_zero: photo,
    odometer_start: photo,
    odometer_end: photo,
    fuel_receipt: photo,
});

export type DriverLogFormValues = z.output<typeof driverLogSchema>;

// Aturan sama dengan App\Http\Requests\DriverLog\UpdateDriverLogRequest: hanya foto, minimal satu foto baru
export const editDriverLogSchema = z
    .object({
        fuel_from_zero: photo,
        odometer_start: photo,
        odometer_end: photo,
        fuel_receipt: photo,
    })
    .refine((values) => Object.values(values).some((file) => file !== null), {
        message: 'Pilih minimal satu foto untuk diganti',
        path: ['photos'],
    });

export type EditDriverLogFormValues = z.output<typeof editDriverLogSchema>;

export type DriverLogPhotoField = 'fuel_from_zero' | 'odometer_start' | 'odometer_end' | 'fuel_receipt';

// 4 foto log beserta labelnya (urutan kolom tabel & kotak foto di form); key = nama field API (DriverLog::PHOTO_FIELDS)
export const LOG_PHOTOS: { key: DriverLogPhotoField; label: string }[] = [
    { key: 'fuel_from_zero', label: 'Foto BBM (dari 0)' },
    { key: 'odometer_start', label: 'Odometer awal' },
    { key: 'odometer_end', label: 'Odometer akhir' },
    { key: 'fuel_receipt', label: 'Nota BBM' },
];

export type DriverLogFormField = 'driverId' | 'loggedAt' | 'plateNumber' | DriverLogPhotoField;

// Key error dari server (snake_case) ke field form
export const DRIVER_LOG_ERROR_MAP: Record<string, DriverLogFormField> = {
    driver_id: 'driverId',
    logged_at: 'loggedAt',
    plate_number: 'plateNumber',
};
