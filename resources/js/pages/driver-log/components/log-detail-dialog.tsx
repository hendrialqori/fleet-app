import { Download, ImageOff } from 'lucide-react';

import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { formatDateTime } from '@/lib/format';
import type { DriverLog } from '@/types/driver-log';
import { photoDownloadUrl } from '../lib/download';
import { LOG_PHOTOS, type DriverLogPhotoField } from '../schema/driver-log';

type LogDetailDialogProps = {
    log: DriverLog;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

// Keterangan di bawah foto; hanya nota BBM yang mencatat waktu upload-nya sendiri
function photoCaption(log: DriverLog, field: DriverLogPhotoField): string | null {
    if (field !== 'fuel_receipt' || !log.photos.fuel_receipt) return null;

    return log.fuel_receipt_uploaded_at ? `Diunggah ${formatDateTime(log.fuel_receipt_uploaded_at)}` : 'Waktu upload tidak tercatat';
}

/**
 * Detail satu log (hanya baca): data log, lalu 4 foto bukti dalam grid 2x2 selebar dialog.
 * Klik foto untuk membukanya dalam ukuran asli di tab baru, atau tombol unduh di samping judulnya.
 */
export function LogDetailDialog({ log, open, onOpenChange }: LogDetailDialogProps) {
    const plate = log.plate_number ?? '-';

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>Detail Log Aktivitas</DialogTitle>
                    <DialogDescription>
                        {log.driver_name ?? 'Pengemudi dihapus'} · {plate}
                    </DialogDescription>
                </DialogHeader>

                <dl className="bg-muted/50 grid grid-cols-2 gap-4 rounded-md border p-4 text-sm sm:grid-cols-4">
                    {[
                        { label: 'Pengemudi', value: log.driver_name ?? '-' },
                        { label: 'No polisi', value: plate },
                        { label: 'Tanggal buat', value: formatDateTime(log.created_at) },
                        { label: 'Terakhir diubah', value: formatDateTime(log.updated_at) },
                    ].map((item) => (
                        <div key={item.label} className="flex flex-col gap-1">
                            <dt className="text-muted-foreground">{item.label}</dt>
                            <dd>{item.value}</dd>
                        </div>
                    ))}
                    <div className="col-span-2 flex flex-col gap-1 sm:col-span-4">
                        <dt className="text-muted-foreground">Status</dt>
                        <dd>
                            {log.refueled ? (
                                <StatusBadge tone="success">Mengisi BBM</StatusBadge>
                            ) : (
                                <StatusBadge tone="neutral">Tidak mengisi BBM</StatusBadge>
                            )}
                        </dd>
                    </div>
                </dl>

                <ul className="grid grid-cols-2 gap-3">
                    {LOG_PHOTOS.map((photo) => {
                        const src = log.photos[photo.key];
                        const caption = photoCaption(log, photo.key);

                        return (
                            <li key={photo.key} className="flex flex-col gap-1.5">
                                <div className="flex min-h-8 items-center justify-between gap-2">
                                    <p className="text-sm font-medium">{photo.label}</p>
                                    {src && (
                                        <Button type="button" variant="ghost" size="icon-sm" asChild>
                                            <a
                                                href={photoDownloadUrl(log.id, photo.key)}
                                                download
                                                aria-label={`Unduh foto ${photo.label} - ${plate}`}
                                            >
                                                <Download />
                                            </a>
                                        </Button>
                                    )}
                                </div>
                                {src ? (
                                    <a
                                        href={src}
                                        target="_blank"
                                        rel="noreferrer"
                                        aria-label={`Buka foto ${photo.label} - ${plate} di tab baru`}
                                        className="bg-muted focus-visible:ring-ring/50 block aspect-[4/3] w-full overflow-hidden rounded-md border outline-none focus-visible:ring-2"
                                    >
                                        <img
                                            src={src}
                                            alt={`${photo.label} - ${plate}`}
                                            className="h-full w-full object-cover transition-transform duration-200 hover:scale-105"
                                        />
                                    </a>
                                ) : (
                                    <div className="bg-muted/50 text-muted-foreground flex aspect-[4/3] w-full flex-col items-center justify-center gap-1.5 rounded-md border border-dashed text-sm">
                                        <ImageOff className="size-5" aria-hidden />
                                        Belum diunggah
                                    </div>
                                )}
                                {caption && <p className="text-muted-foreground text-xs">{caption}</p>}
                            </li>
                        );
                    })}
                </ul>
            </DialogContent>
        </Dialog>
    );
}
