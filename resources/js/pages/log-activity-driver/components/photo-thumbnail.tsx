import { ZoomIn } from 'lucide-react';

import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';

type PhotoThumbnailProps = {
    src: string | null;
    // Judul pratinjau, contoh "Nota BBM - KB 8145 YM"
    title: string;
};

// Thumbnail foto bukti; klik untuk membuka pratinjau ukuran besar. "-" jika foto tidak diunggah.
export function PhotoThumbnail({ src, title }: PhotoThumbnailProps) {
    if (!src) {
        return (
            <span className="text-muted-foreground" aria-label="Tidak ada foto">
                -
            </span>
        );
    }

    return (
        <Dialog>
            <DialogTrigger asChild>
                <button
                    type="button"
                    aria-label={`Lihat foto ${title}`}
                    className="group bg-muted focus-visible:ring-ring/50 relative h-10 w-14 cursor-zoom-in overflow-hidden rounded-md border outline-none focus-visible:ring-2"
                >
                    <img src={src} alt="" className="h-full w-full object-cover transition-transform duration-200 group-hover:scale-110" />
                    <span className="absolute inset-0 flex items-center justify-center bg-black/20 opacity-0 transition-opacity group-hover:opacity-100">
                        <ZoomIn className="size-4 text-white" />
                    </span>
                </button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>Foto bukti yang diunggah pengemudi</DialogDescription>
                </DialogHeader>
                <img src={src} alt={title} className="bg-muted max-h-[70vh] w-full rounded-md object-contain" />
            </DialogContent>
        </Dialog>
    );
}
