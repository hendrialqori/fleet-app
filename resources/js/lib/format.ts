import { differenceInCalendarDays, differenceInCalendarMonths, differenceInCalendarYears, format } from 'date-fns';
import { id } from 'date-fns/locale';

/**
 * Inisial dari huruf pertama kata pertama dan kata terakhir, contoh "Hendri Alqori" -> "HA".
 * Nama satu kata hanya menghasilkan satu huruf ("Kenceng" -> "K").
 */
export function getInitials(name: string): string {
    const words = name.trim().split(/\s+/).filter(Boolean);

    if (words.length === 0) return '?';

    const first = words[0][0];
    const last = words.length > 1 ? words[words.length - 1][0] : '';

    return (first + last).toUpperCase();
}

/**
 * Waktu relatif dalam bahasa Indonesia berdasarkan hari kalender:
 * "Hari ini", "Kemarin", "7 hari lalu", "3 bulan lalu", "2 tahun lalu".
 * Tanggal di masa depan dianggap "Hari ini".
 */
export function formatRelative(date: Date | string, now: Date = new Date()): string {
    const value = typeof date === 'string' ? new Date(date) : date;
    const days = differenceInCalendarDays(now, value);

    if (days <= 0) return 'Hari ini';
    if (days === 1) return 'Kemarin';
    if (days < 30) return `${days} hari lalu`;

    const months = differenceInCalendarMonths(now, value);
    if (months < 12) return `${Math.max(months, 1)} bulan lalu`;

    return `${differenceInCalendarYears(now, value)} tahun lalu`;
}

/** Tanggal tanpa jam untuk tabel, contoh "13/11/2026" */
export function formatDate(date: Date | string): string {
    return format(typeof date === 'string' ? new Date(date) : date, 'dd/MM/yyyy');
}

/** Tanggal lengkap untuk tabel, contoh "13/11/2026 17:05" */
export function formatDateTime(date: Date | string): string {
    return format(typeof date === 'string' ? new Date(date) : date, 'dd/MM/yyyy HH:mm');
}

/** Tanggal panjang untuk tooltip, contoh "Jumat, 13 November 2026 17.05" */
export function formatLongDateTime(date: Date | string): string {
    return format(typeof date === 'string' ? new Date(date) : date, 'EEEE, d MMMM yyyy HH.mm', { locale: id });
}
