import { endOfMonth, format, isValid, parseISO, startOfMonth } from 'date-fns';

import type { FindingReport } from '../components/types';

export type ReportFilters = {
    // Tanggal yyyy-MM-dd; from null = semua tanggal
    from: string | null;
    to: string | null;
};

const DATE_KEY = 'yyyy-MM-dd';

export const toDateKey = (date: Date) => format(date, DATE_KEY);

/** Rentang default: tanggal 1 sampai tanggal terakhir bulan berjalan */
export const currentMonthFilters = (now: Date = new Date()): ReportFilters => ({
    from: toDateKey(startOfMonth(now)),
    to: toDateKey(endOfMonth(now)),
});

const isSameFilters = (a: ReportFilters, b: ReportFilters) => a.from === b.from && a.to === b.to;

/**
 * Laporan yang tanggal dibuatnya (zona waktu lokal) masuk rentang; `to` kosong berarti satu hari `from`.
 * Urutan mengikuti server (terbaru di atas).
 */
export function filterReports(reports: FindingReport[], filters: ReportFilters): FindingReport[] {
    const { from, to } = filters;

    if (!from) return reports;

    return reports.filter((report) => {
        if (!report.created_at) return false;

        const day = toDateKey(new Date(report.created_at));

        return day >= from && day <= (to ?? from);
    });
}

// Tanggal dari URL hanya diterima jika berformat yyyy-MM-dd yang valid
const parseDateParam = (value: string | null) => (value && /^\d{4}-\d{2}-\d{2}$/.test(value) && isValid(parseISO(value)) ? value : null);

/**
 * Baca filter dari URL. Tanpa parameter = bulan berjalan (default),
 * `?range=all` = semua tanggal, `?from=&to=` = rentang tertentu.
 */
export function parseFilters(search: string, now: Date = new Date()): ReportFilters {
    const params = new URLSearchParams(search);

    if (params.get('range') === 'all') return { from: null, to: null };

    const from = parseDateParam(params.get('from'));

    return from ? { from, to: parseDateParam(params.get('to')) } : currentMonthFilters(now);
}

/** Query string untuk filter; rentang default (bulan berjalan) tidak ditulis agar URL tetap pendek */
export function filtersToSearch(filters: ReportFilters, now: Date = new Date()): string {
    if (!filters.from) return '?range=all';
    if (isSameFilters(filters, currentMonthFilters(now))) return '';

    const params = new URLSearchParams({ from: filters.from });

    if (filters.to) params.set('to', filters.to);

    return `?${params.toString()}`;
}
