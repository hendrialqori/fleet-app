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
    ACTIVITY_LOG_ERROR_MAP,
    activityLogSchema,
    LOG_PHOTOS,
    MAX_LOG_PHOTO_MB,
    type ActivityLogFormField,
    type ActivityLogFormValues,
    type ActivityLogPhotoField,
} from '../schema/activity-log';

export type DriverOption = {
    id: number;
    fullname: string;
};

type AddLogDialogProps = {
    drivers: DriverOption[];
    vehicles: string[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSubmit: (values: ActivityLogFormValues, helpers: SubmitHelpers) => void;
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
        recordedAt: nowInputValue(),
        plateNumber: '',
        fuel_from_zero: null as File | null,
        odometer_start: null as File | null,
        odometer_end: null as File | null,
        fuel_receipt: null as File | null,
    });
    const form = useFormErrors<ActivityLogFormField>({ map: ACTIVITY_LOG_ERROR_MAP });

    const change = <K extends keyof typeof values>(field: K, value: (typeof values)[K]) => {
        setValues((current) => ({ ...current, [field]: value }));
        form.clearError(field);
    };

    const setPhoto = (field: ActivityLogPhotoField, file: File | null) => change(field, file);

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();

        const parsed = form.validate(activityLogSchema, values);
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
                            <Field data-invalid={!!form.errors.recordedAt}>
                                <FieldLabel htmlFor="log-recorded-at">Waktu</FieldLabel>
                                <Input
                                    id="log-recorded-at"
                                    type="datetime-local"
                                    max={nowInputValue()}
                                    value={values.recordedAt}
                                    aria-invalid={!!form.errors.recordedAt}
                                    onChange={(event) => change('recordedAt', event.target.value)}
                                />
                                <FieldDescription>Tanggal log; pengemudi belum boleh punya log di tanggal ini</FieldDescription>
                                {form.errors.recordedAt && <FieldError>{form.errors.recordedAt}</FieldError>}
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
