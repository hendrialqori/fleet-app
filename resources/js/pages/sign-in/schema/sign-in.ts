import { z } from 'zod';

// Aturan sama dengan App\Http\Requests\Auth\LoginRequest; kecocokan email & password dicek di server.

export const signInSchema = z.object({
    email: z.string().trim().toLowerCase().min(1, 'Email wajib diisi').pipe(z.email('Format email tidak valid')),
    password: z.string().min(1, 'Password wajib diisi'),
});

export type SignInValues = z.output<typeof signInSchema>;

export type SignInField = 'email' | 'password';
