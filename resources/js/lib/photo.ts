import { z } from 'zod';

// Aturan foto yang sama dengan rule "photo" di Form Request (DriverRequest, VehicleRequest)

export const MAX_PHOTO_MB = 2;
export const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/** Foto opsional dari input file; null = tidak ada file baru */
export const photoFileSchema = z
    .instanceof(File)
    .refine((file) => PHOTO_TYPES.includes(file.type), 'Foto harus berformat JPG, PNG, atau WEBP')
    .refine((file) => file.size <= MAX_PHOTO_MB * 1024 * 1024, `Ukuran foto maksimal ${MAX_PHOTO_MB} MB`)
    .nullable();
