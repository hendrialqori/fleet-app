import { router } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { useState } from 'react';

import { StatusBadge } from '@/components/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { useFormErrors } from '@/hooks/use-form-errors';
import { formatDate, formatDateTime } from '@/lib/format';
import type { Profile } from '@/types/profile';
import { profileSchema, type ProfileField } from '../schema/profile';
import { SavedMessage } from './saved-message';
import { SettingsCard } from './settings-card';

/**
 * Data akun: nama bisa diubah; email, role, dan status hanya ditampilkan (diubah admin di halaman Pengguna).
 */
// onSaved: dipanggil setelah nama tersimpan (halaman memuat ulang kolom aktivitas)
export function AccountSection({ profile, onSaved }: { profile: Profile; onSaved: () => void }) {
    const [name, setName] = useState(profile.name);
    const [saved, setSaved] = useState(false);
    const form = useFormErrors<ProfileField>();

    const changed = name.trim() !== profile.name;

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        const parsed = form.validate(profileSchema, { name });
        if (!parsed) return;

        const { close, setErrors } = form.helpers(() => {
            setSaved(true);
            onSaved();
        });
        // Sesuai App\Http\Requests\Settings\ProfileUpdateRequest
        router.put(route('settings.profile.update'), { name: parsed.name }, { preserveScroll: true, onSuccess: close, onError: setErrors });
    };

    return (
        <SettingsCard id="account-title" title="Akun" description="Nama Anda tampil di aplikasi dan di log aktivitas.">
            <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-5 px-5 py-5">
                <Field data-invalid={!!form.errors.name}>
                    <FieldLabel htmlFor="profile-name">Nama</FieldLabel>
                    <Input
                        id="profile-name"
                        value={name}
                        autoComplete="name"
                        aria-invalid={!!form.errors.name}
                        onChange={(event) => {
                            setName(event.target.value);
                            setSaved(false);
                            form.clearError('name');
                        }}
                    />
                    {form.errors.name && <FieldError>{form.errors.name}</FieldError>}
                </Field>

                <Field>
                    <FieldLabel htmlFor="profile-email">Email</FieldLabel>
                    <Input id="profile-email" value={profile.email} readOnly disabled />
                </Field>

                <dl className="grid gap-4 text-sm sm:grid-cols-3">
                    <div className="flex flex-col gap-1.5">
                        <dt className="text-muted-foreground">Role</dt>
                        <dd className="flex flex-wrap gap-1">
                            {profile.roles.length > 0 ? (
                                profile.roles.map((role) => (
                                    <Badge key={role} variant="secondary">
                                        {role}
                                    </Badge>
                                ))
                            ) : (
                                <span className="text-muted-foreground">Belum ada role</span>
                            )}
                        </dd>
                    </div>
                    <div className="flex flex-col gap-1.5">
                        <dt className="text-muted-foreground">Status</dt>
                        <dd>
                            {profile.email_verified_at ? (
                                <StatusBadge tone="success">Aktif sejak {formatDate(profile.email_verified_at)}</StatusBadge>
                            ) : (
                                <StatusBadge tone="warning">Belum aktif</StatusBadge>
                            )}
                        </dd>
                    </div>
                    <div className="flex flex-col gap-1.5">
                        <dt className="text-muted-foreground">Akun dibuat</dt>
                        <dd>{profile.created_at ? formatDateTime(profile.created_at) : '-'}</dd>
                    </div>
                </dl>

                <div className="flex flex-wrap items-center justify-end gap-3 border-t border-[#F0F0F2] pt-4">
                    {saved && <SavedMessage>Nama berhasil disimpan</SavedMessage>}
                    <Button type="submit" disabled={!changed || form.processing}>
                        {form.processing && <LoaderCircle className="animate-spin" />}
                        Simpan
                    </Button>
                </div>
            </form>
        </SettingsCard>
    );
}
