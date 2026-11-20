import { z } from 'zod';

// Aturan foto yang sama dengan rule "photo" di Form Request (DriverRequest, VehicleRequest)

export const MAX_PHOTO_MB = 2;
export const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/**
 * Schema foto opsional dari input file dengan batas ukuran tertentu; null = tidak ada file baru.
 *
 * @example createPhotoFileSchema(5) // foto log aktivitas (ActivityLog), maks 5 MB
 */
export const createPhotoFileSchema = (maxMb: number) =>
    z
        .instanceof(File)
        .refine((file) => PHOTO_TYPES.includes(file.type), 'Foto harus berformat JPG, PNG, atau WEBP')
        .refine((file) => file.size <= maxMb * 1024 * 1024, `Ukuran foto maksimal ${maxMb} MB`)
        .nullable();

/** Foto opsional pengemudi & kendaraan (maks 2 MB) */
export const photoFileSchema = createPhotoFileSchema(MAX_PHOTO_MB);
