import { ChevronLeft, ChevronRight, Download } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { formatDateTime } from '@/lib/format';
import type { DriverLog } from '@/types/driver-log';
import { photoDownloadUrl } from '../lib/download';
import { galleryPhotos } from '../lib/photos';
import type { DriverLogPhotoField } from '../schema/driver-log';

type PhotoGalleryDialogProps = {
    log: DriverLog;
    // Foto yang dibuka pertama kali
    initialKey: DriverLogPhotoField;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Pratinjau foto bukti satu log ukuran asli, dengan tombol (dan panah keyboard) ke foto sebelumnya/berikutnya.
 * Halaman memasang ulang komponen ini (key) setiap dibuka, jadi posisi awal selalu foto yang diklik.
 */
export function PhotoGalleryDialog({ log, initialKey, open, onOpenChange }: PhotoGalleryDialogProps) {
    const photos = galleryPhotos(log);
    const [index, setIndex] = useState(() =>
        Math.max(
            0,
            photos.findIndex((photo) => photo.key === initialKey),
        ),
    );
    const current = photos[index];

    const go = (step: number) => setIndex((value) => (value + step + photos.length) % photos.length);

    const handleKeyDown = (event: React.KeyboardEvent) => {
        if (photos.length < 2) return;
        if (event.key === 'ArrowLeft') go(-1);
        if (event.key === 'ArrowRight') go(1);
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-2xl" onKeyDown={handleKeyDown}>
                <DialogHeader>
                    <DialogTitle>{current ? current.label : 'Foto bukti'}</DialogTitle>
                    <DialogDescription>
                        {log.plate_number ?? '-'} · {log.driver_name ?? '-'} · {formatDateTime(log.created_at)}
                    </DialogDescription>
                </DialogHeader>

                {current && <img src={current.src} alt={current.label} className="bg-muted max-h-[65vh] w-full rounded-md object-contain" />}

                <div className="flex flex-wrap items-center justify-between gap-2">
                    {/* Unduh foto yang sedang tampil, ukuran asli */}
                    {current && (
                        <Button type="button" variant="outline" size="sm" asChild>
                            <a href={photoDownloadUrl(log.id, current.key)} download>
                                <Download />
                                Unduh
                            </a>
                        </Button>
                    )}
                    {photos.length > 1 && (
                        <div className="flex items-center gap-2">
                            <Button type="button" variant="outline" size="sm" onClick={() => go(-1)}>
                                <ChevronLeft />
                                Sebelumnya
                            </Button>
                            <span className="text-muted-foreground text-sm" aria-live="polite">
                                {index + 1} / {photos.length}
                            </span>
                            <Button type="button" variant="outline" size="sm" onClick={() => go(1)}>
                                Berikutnya
                                <ChevronRight />
                            </Button>
                        </div>
                    )}
                </div>
            </DialogContent>
        </Dialog>
    );
}
