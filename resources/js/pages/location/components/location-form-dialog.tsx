import { LoaderCircle } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useFormErrors } from '@/hooks/use-form-errors';
import type { Location } from '@/types/location';
import type { SubmitHelpers } from '@/types/rbac';
import { locationSchema, type LocationFormField, type LocationFormValues } from '../schema/location';

type LocationFormDialogProps = {
    // null = tambah lokasi baru
    location: Location | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSubmit: (values: LocationFormValues, helpers: SubmitHelpers) => void;
};

// Isi form diambil dari lokasi saat komponen dipasang; halaman memasang ulang (key) setiap dialog dibuka
export function LocationFormDialog({ location, open, onOpenChange, onSubmit }: LocationFormDialogProps) {
    const isEdit = location !== null;
    const [values, setValues] = useState({
        name: location?.name ?? '',
        address: location?.address ?? '',
    });
    const form = useFormErrors<LocationFormField>();

    const change = (field: LocationFormField, value: string) => {
        setValues((current) => ({ ...current, [field]: value }));
        form.clearError(field);
    };

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        const parsed = form.validate(locationSchema, values);
        if (!parsed) return;
        onSubmit(
            parsed,
            form.helpers(() => onOpenChange(false)),
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{isEdit ? 'Edit Lokasi' : 'Tambah Lokasi'}</DialogTitle>
                    <DialogDescription>{isEdit ? 'Ubah data lokasi cabang' : 'Daftarkan lokasi cabang baru'}</DialogDescription>
                </DialogHeader>
                <form onSubmit={handleSubmit} noValidate>
                    <FieldGroup>
                        <Field data-invalid={!!form.errors.name}>
                            <FieldLabel htmlFor="location-name">Nama lokasi</FieldLabel>
                            <Input
                                id="location-name"
                                placeholder="Contoh: Cabang Pontianak"
                                autoComplete="off"
                                value={values.name}
                                aria-invalid={!!form.errors.name}
                                onChange={(event) => change('name', event.target.value)}
                                autoFocus
                            />
                            {form.errors.name && <FieldError>{form.errors.name}</FieldError>}
                        </Field>
                        <Field data-invalid={!!form.errors.address}>
                            <FieldLabel htmlFor="location-address">Alamat</FieldLabel>
                            <Textarea
                                id="location-address"
                                placeholder="Contoh: Jl. Ahmad Yani No. 1, Pontianak"
                                rows={3}
                                value={values.address}
                                aria-invalid={!!form.errors.address}
                                onChange={(event) => change('address', event.target.value)}
                            />
                            <FieldDescription>Opsional</FieldDescription>
                            {form.errors.address && <FieldError>{form.errors.address}</FieldError>}
                        </Field>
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
