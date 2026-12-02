import { ZoomIn } from 'lucide-react';

type PhotoThumbnailProps = {
    // Foto ukuran asli, dibuka di pratinjau
    src: string | null;
    // Thumbnail kecil yang ditampilkan di tabel
    thumbnailSrc: string | null;
    // Judul pratinjau, contoh "Nota BBM - KB 8145 YM"
    title: string;
    // Buka pratinjau ukuran besar; satu dialog dipakai bersama oleh semua thumbnail di halaman
    onPreview: (photo: { src: string; title: string }) => void;
};

// Thumbnail foto bukti; klik untuk membuka pratinjau ukuran besar. "-" jika foto tidak diunggah.
export function PhotoThumbnail({ src, thumbnailSrc, title, onPreview }: PhotoThumbnailProps) {
    if (!src) {
        return (
            <span className="text-muted-foreground" aria-label="Tidak ada foto">
                -
            </span>
        );
    }

    return (
        <button
            type="button"
            aria-label={`Lihat foto ${title}`}
            onClick={() => onPreview({ src, title })}
            className="group bg-muted focus-visible:ring-ring/50 relative h-10 w-14 cursor-zoom-in overflow-hidden rounded-md border outline-none focus-visible:ring-2"
        >
            {/* lazy + async: foto di luar layar tidak dimuat dulu dan decoding tidak menahan render */}
            <img
                src={thumbnailSrc ?? src}
                alt=""
                loading="lazy"
                decoding="async"
                className="h-full w-full object-cover transition-transform duration-200 group-hover:scale-110"
            />
            <span className="absolute inset-0 flex items-center justify-center bg-black/20 opacity-0 transition-opacity group-hover:opacity-100">
                <ZoomIn className="size-4 text-white" />
            </span>
        </button>
    );
}
