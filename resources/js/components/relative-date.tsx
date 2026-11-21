import { parseISO } from 'date-fns';

import { formatDate, formatDateTime, formatRelative } from '@/lib/format';

type RelativeDateProps = {
    value: string | null;
    // true untuk tanggal tanpa jam (yyyy-mm-dd), contoh tanggal log
    dateOnly?: boolean;
};

// Tanggal di tabel: waktu relatif ("Kemarin") dengan tanggal lengkap di bawahnya; "-" jika kosong
export function RelativeDate({ value, dateOnly = false }: RelativeDateProps) {
    if (!value) return <span className="text-muted-foreground">-</span>;

    // parseISO membaca "yyyy-mm-dd" sebagai tengah malam waktu lokal (new Date() membacanya sebagai UTC)
    const date = parseISO(value);

    return (
        <div className="whitespace-nowrap">
            <p>{formatRelative(date)}</p>
            <p className="text-muted-foreground text-xs">{dateOnly ? formatDate(date) : formatDateTime(date)}</p>
        </div>
    );
}
