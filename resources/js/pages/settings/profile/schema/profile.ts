import { z } from 'zod';

import { isStrongPassword, PASSWORD_NOT_STRONG } from '@/lib/password';

// Aturan sama dengan App\Http\Requests\Settings\ProfileUpdateRequest
export const profileSchema = z.object({
    name: z.string().trim().min(1, 'Nama wajib diisi').max(255, 'Nama maksimal 255 karakter'),
});

export type ProfileField = 'name';

// Aturan sama dengan App\Http\Requests\Settings\PasswordUpdateRequest; kecocokan password lama dicek di server
export const passwordSchema = z
    .object({
        currentPassword: z.string().min(1, 'Password lama wajib diisi'),
        password: z.string().min(1, 'Password baru wajib diisi').refine(isStrongPassword, PASSWORD_NOT_STRONG),
        passwordConfirmation: z.string(),
    })
    .refine((values) => values.password === values.passwordConfirmation, {
        message: 'Konfirmasi password tidak sama dengan password baru',
        path: ['passwordConfirmation'],
    })
    .refine((values) => values.password !== values.currentPassword, {
        message: 'Password baru harus berbeda dari password lama',
        path: ['password'],
    });

export type PasswordValues = z.output<typeof passwordSchema>;

export type PasswordField = 'currentPassword' | 'password' | 'passwordConfirmation';

// Key error dari server (snake_case) ke field form
export const PASSWORD_ERROR_MAP: Record<string, PasswordField> = {
    current_password: 'currentPassword',
    password_confirmation: 'passwordConfirmation',
};
