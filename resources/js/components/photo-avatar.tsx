import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { cn } from '@/lib/utils';

type PhotoAvatarProps = {
    src: string | null;
    alt: string;
    // Ditampilkan jika tidak ada foto, contoh inisial nama atau ikon
    fallback: React.ReactNode;
    // Jika diisi dan ada foto, avatar bisa diklik (mis. untuk membuka pratinjau)
    onPreview?: () => void;
    className?: string;
};

// Foto berbentuk kotak dengan sudut tumpul (Avatar bawaan berbentuk lingkaran,
// jadi wadah, garis tepi "after:", gambar, dan fallback-nya di-override semua).
export function PhotoAvatar({ src, alt, fallback, onPreview, className }: PhotoAvatarProps) {
    const avatar = (
        <Avatar className={cn('size-10 rounded-md after:rounded-md', className)}>
            {src && <AvatarImage src={src} alt={alt} className="rounded-md object-cover" />}
            <AvatarFallback className="rounded-md">{fallback}</AvatarFallback>
        </Avatar>
    );

    if (!src || !onPreview) return avatar;

    return (
        <button
            type="button"
            onClick={onPreview}
            className="focus-visible:ring-ring/50 cursor-zoom-in rounded-md outline-none focus-visible:ring-3"
            aria-label={`Lihat ${alt}`}
        >
            {avatar}
        </button>
    );
}
