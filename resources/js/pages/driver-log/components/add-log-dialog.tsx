import { format } from 'date-fns';
import { ImageIcon, LoaderCircle } from 'lucide-react';
import { useState } from 'react';

import { PhotoField } from '@/components/photo-field';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useFormErrors } from '@/hooks/use-form-errors';
import type { SubmitHelpers } from '@/types/rbac';
import {
    DRIVER_LOG_ERROR_MAP,
    driverLogSchema,
    LOG_PHOTOS,
    MAX_LOG_PHOTO_MB,
    type DriverLogFormField,
    type DriverLogFormValues,
    type DriverLogPhotoField,
} from '../schema/driver-log';

export type DriverOption = {
    id: number;
    fullname: string;
};

type AddLogDialogProps = {
    drivers: DriverOption[];
    vehicles: string[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSubmit: (values: DriverLogFormValues, helpers: SubmitHelpers) => void;
};

// Nilai input datetime-local untuk waktu sekarang, contoh "2026-11-20T14:30"
const nowInputValue = () => format(new Date(), "yyyy-MM-dd'T'HH:mm");

/**
 * Tambah log dari admin untuk pengemudi yang kendala upload di aplikasi PWA.
 * Halaman memasang ulang (key) setiap dialog dibuka agar isi form selalu kosong.
 */
export function AddLogDialog({ drivers, vehicles, open, onOpenChange, onSubmit }: AddLogDialogProps) {
    const [values, setValues] = useState({
        driverId: '',
        loggedAt: nowInputValue(),
        plateNumber: '',
        fuel_from_zero: null as File | null,
        odometer_start: null as File | null,
        odometer_end: null as File | null,
        fuel_receipt: null as File | null,
    });
    const form = useFormErrors<DriverLogFormField>({ map: DRIVER_LOG_ERROR_MAP });

    const change = <K extends keyof typeof values>(field: K, value: (typeof values)[K]) => {
        setValues((current) => ({ ...current, [field]: value }));
        form.clearError(field);
    };

    const setPhoto = (field: DriverLogPhotoField, file: File | null) => change(field, file);

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();

        const parsed = form.validate(driverLogSchema, values);
        if (!parsed) return;

        onSubmit(
            parsed,
            form.helpers(() => onOpenChange(false)),
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Tambah Log Aktivitas</DialogTitle>
                    <DialogDescription>Untuk pengemudi yang kendala upload di aplikasi</DialogDescription>
                </DialogHeader>
                <form onSubmit={handleSubmit} noValidate>
                    <FieldGroup>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field data-invalid={!!form.errors.driverId}>
                                <FieldLabel htmlFor="log-driver">Pengemudi</FieldLabel>
                                <Select value={values.driverId} onValueChange={(value) => change('driverId', value)}>
                                    <SelectTrigger id="log-driver" className="w-full" aria-invalid={!!form.errors.driverId}>
                                        <SelectValue placeholder="Pilih pengemudi" />
                                    </SelectTrigger>
                                    <SelectContent position="popper">
                                        {drivers.map((driver) => (
                                            <SelectItem key={driver.id} value={String(driver.id)}>
                                                {driver.fullname}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {form.errors.driverId && <FieldError>{form.errors.driverId}</FieldError>}
                            </Field>
                            <Field data-invalid={!!form.errors.plateNumber}>
                                <FieldLabel htmlFor="log-plate">No polisi</FieldLabel>
                                <Select value={values.plateNumber} onValueChange={(value) => change('plateNumber', value)}>
                                    <SelectTrigger id="log-plate" className="w-full" aria-invalid={!!form.errors.plateNumber}>
                                        <SelectValue placeholder="Pilih kendaraan" />
                                    </SelectTrigger>
                                    <SelectContent position="popper">
                                        {vehicles.map((plate) => (
                                            <SelectItem key={plate} value={plate}>
                                                {plate}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {form.errors.plateNumber && <FieldError>{form.errors.plateNumber}</FieldError>}
                            </Field>
                            <Field data-invalid={!!form.errors.loggedAt}>
                                <FieldLabel htmlFor="log-logged-at">Waktu</FieldLabel>
                                <Input
                                    id="log-logged-at"
                                    type="datetime-local"
                                    max={nowInputValue()}
                                    value={values.loggedAt}
                                    aria-invalid={!!form.errors.loggedAt}
                                    onChange={(event) => change('loggedAt', event.target.value)}
                                />
                                <FieldDescription>Tanggal log; pengemudi belum boleh punya log di tanggal ini</FieldDescription>
                                {form.errors.loggedAt && <FieldError>{form.errors.loggedAt}</FieldError>}
                            </Field>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            {LOG_PHOTOS.map((photo) => (
                                <PhotoField
                                    key={photo.key}
                                    id={`log-${photo.key}`}
                                    label={`${photo.label} (opsional)`}
                                    maxMb={MAX_LOG_PHOTO_MB}
                                    file={values[photo.key]}
                                    currentUrl={null}
                                    alt={photo.label}
                                    fallback={<ImageIcon className="size-1/2" />}
                                    error={form.errors[photo.key]}
                                    onSelect={(file) => setPhoto(photo.key, file)}
                                    onRemove={() => setPhoto(photo.key, null)}
                                />
                            ))}
                        </div>

                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Batal
                                </Button>
                            </DialogClose>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                <span>Simpan</span>
                            </Button>
                        </DialogFooter>
                    </FieldGroup>
                </form>
            </DialogContent>
        </Dialog>
    );
}
