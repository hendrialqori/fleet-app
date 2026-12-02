import { LoaderCircle } from 'lucide-react';
import { useState } from 'react';

import { PasswordInput } from '@/components/password-input';
import { PhotoField } from '@/components/photo-field';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useFormErrors } from '@/hooks/use-form-errors';
import { getInitials } from '@/lib/format';
import { DRIVER_POSITIONS, type Driver, type DriverPosition } from '@/types/driver';
import type { SubmitHelpers } from '@/types/rbac';
import { createDriverSchema, updateDriverSchema, type DriverFormField, type DriverFormValues } from '../schema/driver';

type DriverFormDialogProps = {
    // null = tambah driver baru
    driver: Driver | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSubmit: (values: DriverFormValues, helpers: SubmitHelpers) => void;
};

type DriverFields = {
    username: string;
    fullname: string;
    position: DriverPosition;
    password: string;
    photo: File | null;
    removePhoto: boolean;
};

// Isi form diambil dari driver saat komponen dipasang; halaman memasang ulang (key) setiap dialog dibuka
export function DriverFormDialog({ driver, open, onOpenChange, onSubmit }: DriverFormDialogProps) {
    const isEdit = driver !== null;
    const [values, setValues] = useState<DriverFields>({
        username: driver?.username ?? '',
        fullname: driver?.fullname ?? '',
        position: driver?.position ?? 'driver',
        // Password disimpan plain text, jadi saat edit langsung terisi password saat ini
        password: driver?.password ?? '',
        photo: null,
        removePhoto: false,
    });
    const form = useFormErrors<DriverFormField>({ map: { remove_photo: 'photo', removePhoto: 'photo' } });

    const change = <K extends keyof DriverFields>(field: K, value: DriverFields[K]) => {
        setValues((current) => ({ ...current, [field]: value }));
        if (field !== 'removePhoto') form.clearError(field as DriverFormField);
    };

    // Memilih file baru membatalkan tanda hapus; menghapus membuang file baru sekaligus foto lama
    const selectPhoto = (file: File) => {
        setValues((current) => ({ ...current, photo: file, removePhoto: false }));
        form.clearError('photo');
    };
    const removePhoto = () => {
        setValues((current) => ({ ...current, photo: null, removePhoto: true }));
        form.clearError('photo');
    };

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        const parsed = form.validate(isEdit ? updateDriverSchema : createDriverSchema, values);
        if (!parsed) return;
        // Password kosong saat edit berarti tidak diubah
        onSubmit(
            { ...parsed, password: parsed.password || null },
            form.helpers(() => onOpenChange(false)),
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{isEdit ? 'Edit Pengemudi' : 'Tambah Pengemudi'}</DialogTitle>
                    <DialogDescription>
                        {isEdit
                            ? 'Ubah data dan akun login pengemudi'
                            : 'Buat akun login aplikasi pengemudi. Akun baru belum aktif sampai diverifikasi.'}
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={handleSubmit} noValidate>
                    <FieldGroup>
                        <Field data-invalid={!!form.errors.fullname}>
                            <FieldLabel htmlFor="driver-fullname">Nama lengkap</FieldLabel>
                            <Input
                                id="driver-fullname"
                                placeholder="Contoh: Angga Hari Mukti"
                                value={values.fullname}
                                aria-invalid={!!form.errors.fullname}
                                onChange={(event) => change('fullname', event.target.value)}
                                autoFocus
                            />
                            {form.errors.fullname && <FieldError>{form.errors.fullname}</FieldError>}
                        </Field>
                        <Field data-invalid={!!form.errors.username}>
                            <FieldLabel htmlFor="driver-username">Username</FieldLabel>
                            <Input
                                id="driver-username"
                                placeholder="Contoh: angga"
                                autoComplete="off"
                                autoCapitalize="none"
                                value={values.username}
                                aria-invalid={!!form.errors.username}
                                onChange={(event) => change('username', event.target.value)}
                            />
                            <FieldDescription>Dipakai untuk login di aplikasi pengemudi</FieldDescription>
                            {form.errors.username && <FieldError>{form.errors.username}</FieldError>}
                        </Field>
                        <Field data-invalid={!!form.errors.position}>
                            <FieldLabel htmlFor="driver-position">Jabatan</FieldLabel>
                            <Select value={values.position} onValueChange={(value) => change('position', value as DriverPosition)}>
                                <SelectTrigger id="driver-position" className="w-full" aria-invalid={!!form.errors.position}>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {DRIVER_POSITIONS.map((item) => (
                                        <SelectItem key={item.value} value={item.value}>
                                            {item.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {form.errors.position && <FieldError>{form.errors.position}</FieldError>}
                        </Field>
                        <Field data-invalid={!!form.errors.password}>
                            <FieldLabel htmlFor="driver-password">Password</FieldLabel>
                            <PasswordInput
                                id="driver-password"
                                placeholder={isEdit ? 'Kosongkan jika tidak diubah' : 'Masukkan password'}
                                autoComplete="new-password"
                                value={values.password}
                                aria-invalid={!!form.errors.password}
                                onChange={(event) => change('password', event.target.value)}
                            />
                            {form.errors.password && <FieldError>{form.errors.password}</FieldError>}
                        </Field>
                        <PhotoField
                            id="driver-photo"
                            file={values.photo}
                            currentUrl={values.removePhoto ? null : (driver?.photo_url ?? null)}
                            alt={`foto ${values.fullname || 'pengemudi'}`}
                            fallback={getInitials(values.fullname)}
                            error={form.errors.photo}
                            onSelect={selectPhoto}
                            onRemove={removePhoto}
                        />
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Batal
                                </Button>
                            </DialogClose>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                <span>{isEdit ? 'Simpan' : 'Tambah'}</span>
                            </Button>
                        </DialogFooter>
                    </FieldGroup>
                </form>
            </DialogContent>
        </Dialog>
    );
}
