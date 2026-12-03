import { router } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { useState } from 'react';

import { PasswordInput } from '@/components/password-input';
import { PasswordStrengthMeter } from '@/components/password-strength';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { useFormErrors } from '@/hooks/use-form-errors';
import { PASSWORD_ERROR_MAP, passwordSchema, type PasswordField, type PasswordValues } from '../schema/profile';
import { SavedMessage } from './saved-message';
import { SettingsCard } from './settings-card';

const EMPTY: Record<PasswordField, string> = { currentPassword: '', password: '', passwordConfirmation: '' };

// Bentuk body request sesuai App\Http\Requests\Settings\PasswordUpdateRequest
const toPayload = ({ currentPassword, password, passwordConfirmation }: PasswordValues) => ({
    current_password: currentPassword,
    password,
    password_confirmation: passwordConfirmation,
});

const FIELDS: { field: PasswordField; label: string; autoComplete: string }[] = [
    { field: 'currentPassword', label: 'Password lama', autoComplete: 'current-password' },
    { field: 'password', label: 'Password baru', autoComplete: 'new-password' },
    { field: 'passwordConfirmation', label: 'Ulangi password baru', autoComplete: 'new-password' },
];

/**
 * Ganti password sendiri dengan memasukkan password lama. Isian dikosongkan setelah berhasil maupun gagal
 * (password lama yang salah juga dikosongkan agar diketik ulang).
 */
// onSaved: dipanggil setelah password diganti (halaman memuat ulang kolom aktivitas)
export function PasswordSection({ onSaved }: { onSaved: () => void }) {
    const [values, setValues] = useState(EMPTY);
    const [saved, setSaved] = useState(false);
    const form = useFormErrors<PasswordField>({ map: PASSWORD_ERROR_MAP });

    const handleChange = (field: PasswordField, value: string) => {
        setValues((current) => ({ ...current, [field]: value }));
        setSaved(false);
        form.clearError(field);
    };

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        const parsed = form.validate(passwordSchema, values);
        if (!parsed) return;

        const { close, setErrors } = form.helpers(() => {
            setValues(EMPTY);
            setSaved(true);
            onSaved();
        });
        router.put(route('settings.password.update'), toPayload(parsed), {
            preserveScroll: true,
            onSuccess: close,
            onError: (errors) => {
                setErrors(errors);
                if (errors.current_password) setValues((current) => ({ ...current, currentPassword: '' }));
            },
        });
    };

    return (
        <SettingsCard id="password-title" title="Password" description="Gunakan password yang kuat dan tidak dipakai di aplikasi lain.">
            <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-5 px-5 py-5">
                <FieldGroup className="max-w-md">
                    {FIELDS.map(({ field, label, autoComplete }) => (
                        <Field key={field} data-invalid={!!form.errors[field]}>
                            <FieldLabel htmlFor={`profile-${field}`}>{label}</FieldLabel>
                            <PasswordInput
                                id={`profile-${field}`}
                                autoComplete={autoComplete}
                                value={values[field]}
                                aria-invalid={!!form.errors[field]}
                                onChange={(event) => handleChange(field, event.target.value)}
                            />
                            {field === 'password' && values.password && (
                                <PasswordStrengthMeter password={values.password} invalid={!!form.errors.password} />
                            )}
                            {form.errors[field] && <FieldError>{form.errors[field]}</FieldError>}
                        </Field>
                    ))}
                </FieldGroup>

                <div className="flex flex-wrap items-center justify-end gap-3 border-t border-[#F0F0F2] pt-4">
                    {saved && <SavedMessage>Password berhasil diganti</SavedMessage>}
                    <Button type="submit" disabled={form.processing}>
                        {form.processing && <LoaderCircle className="animate-spin" />}
                        Ganti password
                    </Button>
                </div>
            </form>
        </SettingsCard>
    );
}
