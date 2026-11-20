import { z } from 'zod';

import { photoFileSchema } from '@/lib/photo';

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

export const createDriverSchema = z.object({
    username,
    fullname,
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
    // null saat edit tanpa mengganti password
    password: string | null;
    photo: File | null;
    removePhoto: boolean;
};

export type DriverFormField = 'username' | 'fullname' | 'password' | 'photo';
