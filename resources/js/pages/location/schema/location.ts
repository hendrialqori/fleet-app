import { z } from 'zod';

// Aturan sama dengan App\Http\Requests\Location\LocationRequest; nama yang sudah terdaftar dicek di server.

export const MAX_ADDRESS = 1000;

export const locationSchema = z.object({
    name: z.string().trim().min(1, 'Nama lokasi wajib diisi').max(255, 'Nama lokasi maksimal 255 karakter'),
    address: z.string().trim().max(MAX_ADDRESS, `Alamat maksimal ${MAX_ADDRESS} karakter`),
});

export type LocationFormValues = z.output<typeof locationSchema>;

export type LocationFormField = 'name' | 'address';
