import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

export type StatusTone = 'success' | 'warning' | 'danger' | 'neutral';

const TONE_CLASSES: Record<StatusTone, string> = {
    success: 'bg-[#E7F6EE] text-[#12703F]',
    warning: 'bg-[#FFF4E0] text-[#8A5300]',
    danger: 'bg-[#FDECEC] text-[#B42318]',
    neutral: 'bg-muted text-muted-foreground',
};

type StatusBadgeProps = {
    tone: StatusTone;
    children: React.ReactNode;
    className?: string;
};

/**
 * Badge status dengan titik warna di depan, contoh "● Aktif" / "● Belum aktif".
 * Dipakai di semua halaman yang menampilkan status agar tampilannya seragam.
 *
 * @example <StatusBadge tone="success">Aktif</StatusBadge>
 */
export function StatusBadge({ tone, children, className }: StatusBadgeProps) {
    return (
        <Badge className={cn('gap-1.5 font-normal', TONE_CLASSES[tone], className)}>
            <span aria-hidden className="size-1.5 rounded-full bg-current" />
            {children}
        </Badge>
    );
}
