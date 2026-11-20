import { formatDateTime, formatRelative } from '@/lib/format';

// Tanggal di tabel: waktu relatif ("Kemarin") dengan tanggal lengkap di bawahnya; "-" jika kosong
export function RelativeDate({ value }: { value: string | null }) {
    if (!value) return <span className="text-muted-foreground">-</span>;

    return (
        <div className="whitespace-nowrap">
            <p>{formatRelative(value)}</p>
            <p className="text-muted-foreground text-xs">{formatDateTime(value)}</p>
        </div>
    );
}
