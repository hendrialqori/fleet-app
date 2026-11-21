import { z } from 'zod';

import { photoFileSchema } from '@/lib/photo';

// Aturan sama dengan App\Http\Requests\Vehicle\VehicleRequest; nomor polisi yang sudah terdaftar dicek di server.

const PLATE_PATTERN = /^[A-Z]{1,2} \d{1,4}( [A-Z]{1,3})?$/;

/**
 * Bakukan nomor polisi seperti di server (VehicleRequest::prepareForValidation),
 * contoh "kb8082cg" / "KB  8082 cg" -> "KB 8082 CG".
 */
export function normalizePlate(value: string): string {
    const compact = value.replace(/\s+/g, '').toUpperCase();
    const parts = compact.match(/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/);
    return parts ? `${parts[1]} ${parts[2]} ${parts[3]}`.trim() : compact;
}

export const vehicleSchema = z.object({
    plateNumber: z
        .string()
        .transform(normalizePlate)
        .pipe(
            z
                .string()
                .min(1, 'Nomor polisi wajib diisi')
                .max(20, 'Nomor polisi maksimal 20 karakter')
                .regex(PLATE_PATTERN, 'Format nomor polisi tidak valid. Contoh: KB 8082 CG'),
        ),
    brandModel: z.string().trim().min(1, 'Merek & model wajib diisi').max(255, 'Merek & model maksimal 255 karakter'),
    // null = tanpa lokasi
    locationId: z.number().nullable(),
    photo: photoFileSchema,
    // true = hapus foto lama saat edit
    removePhoto: z.boolean(),
});

export type VehicleFormValues = z.output<typeof vehicleSchema>;

export type VehicleFormField = 'plateNumber' | 'brandModel' | 'locationId' | 'photo';

// Key error dari server (snake_case) ke field form
export const VEHICLE_ERROR_MAP: Record<string, VehicleFormField> = {
    plate_number: 'plateNumber',
    brand_model: 'brandModel',
    location_id: 'locationId',
    remove_photo: 'photo',
    removePhoto: 'photo',
};
