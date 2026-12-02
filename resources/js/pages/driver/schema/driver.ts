import { z } from 'zod';

import { photoFileSchema } from '@/lib/photo';
import { DRIVER_POSITIONS, type DriverPosition } from '@/types/driver';

// Aturan sama dengan App\Http\Requests\Driver\DriverRequest; username yang sudah dipakai dicek di server.

export const MIN_PASSWORD = 8;

// Huruf besar otomatis dijadikan huruf kecil sebelum dicek
const username = z
    .string()
    .trim()
    .toLowerCase()
    .min(1, 'Username wajib diisi')
    .max(50, 'Username maksimal 50 karakter')
    .regex(/^[a-z0-9._-]+$/, 'Username hanya boleh huruf kecil, angka, titik, "-" atau "_" tanpa spasi');

const fullname = z.string().trim().min(1, 'Nama lengkap wajib diisi').max(255, 'Nama lengkap maksimal 255 karakter');

const position = z.enum(DRIVER_POSITIONS.map((item) => item.value) as [DriverPosition, ...DriverPosition[]], 'Jabatan tidak valid');

export const createDriverSchema = z.object({
    username,
    fullname,
    position,
    password: z.string().min(1, 'Password wajib diisi').min(MIN_PASSWORD, `Password minimal ${MIN_PASSWORD} karakter`),
    photo: photoFileSchema,
    removePhoto: z.boolean(),
});

// Saat edit, password boleh kosong (tidak diubah)
export const updateDriverSchema = createDriverSchema.extend({
    password: z.string().refine((value) => !value || value.length >= MIN_PASSWORD, `Password minimal ${MIN_PASSWORD} karakter`),
});

export type DriverFormValues = {
    username: string;
    fullname: string;
    position: DriverPosition;
    // null saat edit tanpa mengganti password
    password: string | null;
    photo: File | null;
    removePhoto: boolean;
};

export type DriverFormField = 'username' | 'fullname' | 'position' | 'password' | 'photo';
