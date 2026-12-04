import { Download } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { formatDateTime } from '@/lib/format';
import type { ServiceRequestPhoto } from '@/types/service-request';

type ServiceRequestPhotosProps = {
    requestId: number;
    title: string;
    photos: ServiceRequestPhoto[];
    // Teks saat belum ada foto
    emptyText: string;
};

/**
 * Satu kelompok foto pengajuan (dokumentasi atau bukti service): thumbnail yang dibuka di pratinjau
 * ukuran penuh dengan tombol unduh. Satu dialog pratinjau untuk semua thumbnail di kelompok ini.
 */
export function ServiceRequestPhotos({ requestId, title, photos, emptyText }: ServiceRequestPhotosProps) {
    const [previewIndex, setPreviewIndex] = useState<number | null>(null);
    const preview = previewIndex === null ? null : photos[previewIndex];

    return (
        <section className="flex flex-col gap-1.5 text-sm">
            <div className="flex items-center justify-between gap-2">
                <h3 className="text-muted-foreground">{title}</h3>
                {photos.length > 0 && <span className="text-muted-foreground">{photos.length} foto</span>}
            </div>

            {photos.length > 0 ? (
                <div className="grid grid-cols-4 gap-2">
                    {photos.map((photo, index) => (
                        <button
                            key={photo.id}
                            type="button"
                            onClick={() => setPreviewIndex(index)}
                            className="bg-muted focus-visible:ring-ring aspect-square overflow-hidden rounded-md border focus-visible:ring-2 focus-visible:outline-none"
                            aria-label={`Lihat ${title.toLowerCase()} ${index + 1}`}
                        >
                            <img src={photo.thumbnail_url} alt="" loading="lazy" className="size-full object-cover" />
                        </button>
                    ))}
                </div>
            ) : (
                <p className="text-muted-foreground">{emptyText}</p>
            )}

            <Dialog open={preview !== null} onOpenChange={(open) => !open && setPreviewIndex(null)}>
                <DialogContent className="sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {title} {previewIndex !== null && `${previewIndex + 1}/${photos.length}`}
                        </DialogTitle>
                        {preview && <DialogDescription>Diupload {formatDateTime(preview.created_at)}</DialogDescription>}
                    </DialogHeader>
                    {preview && (
                        <>
                            <img src={preview.url} alt={title} className="bg-muted max-h-[65vh] w-full rounded-md object-contain" />
                            <Button type="button" variant="outline" size="sm" className="self-start" asChild>
                                {/* Unduhan biasa (Content-Disposition: attachment), halaman tidak berpindah */}
                                <a href={route('service-requests.photos.download', { serviceRequest: requestId, photo: preview.id })} download>
                                    <Download />
                                    Unduh
                                </a>
                            </Button>
                        </>
                    )}
                </DialogContent>
            </Dialog>
        </section>
    );
}
