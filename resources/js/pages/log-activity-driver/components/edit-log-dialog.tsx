import { ImageIcon, LoaderCircle } from 'lucide-react';
import { useState } from 'react';

import { PhotoField } from '@/components/photo-field';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { FieldError, FieldGroup } from '@/components/ui/field';
import { useFormErrors } from '@/hooks/use-form-errors';
import { formatDateTime } from '@/lib/format';
import type { ActivityLog } from '@/types/activity-log';
import type { SubmitHelpers } from '@/types/rbac';
import {
    editActivityLogSchema,
    LOG_PHOTOS,
    MAX_LOG_PHOTO_MB,
    type ActivityLogPhotoField,
    type EditActivityLogFormValues,
} from '../schema/activity-log';

type EditLogDialogProps = {
    log: ActivityLog;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSubmit: (values: EditActivityLogFormValues, helpers: SubmitHelpers) => void;
};

/**
 * Ubah log: pengemudi, no polisi & waktu hanya ditampilkan (nonaktif), yang bisa dilakukan
 * hanya memilih foto baru untuk mengisi kotak kosong atau mengganti foto lama.
 * Halaman memasang ulang (key) setiap dialog dibuka agar pilihan foto selalu kosong.
 */
export function EditLogDialog({ log, open, onOpenChange, onSubmit }: EditLogDialogProps) {
    const [photos, setPhotos] = useState<Record<ActivityLogPhotoField, File | null>>({
        fuel_from_zero: null,
        odometer_start: null,
        odometer_end: null,
        fuel_receipt: null,
    });
    const form = useFormErrors<ActivityLogPhotoField | 'photos'>();

    const setPhoto = (field: ActivityLogPhotoField, file: File | null) => {
        setPhotos((current) => ({ ...current, [field]: file }));
        form.clearError(field);
        form.clearError('photos');
    };

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();

        const parsed = form.validate(editActivityLogSchema, photos);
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
                    <DialogTitle>Ubah Log Aktivitas</DialogTitle>
                    <DialogDescription>
                        Pilih foto baru untuk mengisi kotak yang kosong atau mengganti foto lama. Pengemudi, no polisi, dan waktu tidak dapat diubah.
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={handleSubmit} noValidate>
                    <FieldGroup>
                        {/* Data log hanya ditampilkan (bukan input) karena tidak dapat diubah */}
                        <dl className="bg-muted/50 grid gap-4 rounded-md border p-4 text-sm sm:grid-cols-3">
                            {[
                                { label: 'Pengemudi', value: log.driver_name ?? '-' },
                                { label: 'No polisi', value: log.plate_number ?? '-' },
                                { label: 'Waktu', value: formatDateTime(log.recorded_at) },
                            ].map((item) => (
                                <div key={item.label} className="flex flex-col gap-1">
                                    <dt className="text-muted-foreground">{item.label}</dt>
                                    <dd>{item.value}</dd>
                                </div>
                            ))}
                        </dl>

                        <div className="grid gap-4 sm:grid-cols-2">
                            {LOG_PHOTOS.map((photo) => (
                                <PhotoField
                                    key={photo.key}
                                    id={`edit-log-${photo.key}`}
                                    label={photo.label}
                                    maxMb={MAX_LOG_PHOTO_MB}
                                    file={photos[photo.key]}
                                    currentUrl={log.photos[photo.key]}
                                    alt={photo.label}
                                    fallback={<ImageIcon className="size-1/2" />}
                                    // Foto tersimpan tidak bisa dihapus; tombol hanya membatalkan foto baru yang dipilih
                                    removable={photos[photo.key] !== null}
                                    removeLabel="Batalkan"
                                    error={form.errors[photo.key]}
                                    onSelect={(file) => setPhoto(photo.key, file)}
                                    onRemove={() => setPhoto(photo.key, null)}
                                />
                            ))}
                        </div>
                        {form.errors.photos && <FieldError>{form.errors.photos}</FieldError>}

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
