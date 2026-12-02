import { endOfMonth, format, startOfMonth } from 'date-fns';

import type { ListQuery } from '@/hooks/use-list-visit';

// Filter diproses di server (App\Http\Requests\FindingReport\FindingReportIndexRequest); di sini hanya bentuk query string-nya

// Filter yang sedang aktif, dikirim balik oleh server sebagai prop `filters`
export type ReportFilters = {
    // Tanggal dibuat yyyy-MM-dd; from null = semua tanggal
    from: string | null;
    to: string | null;
};

export const toDateKey = (date: Date) => format(date, 'yyyy-MM-dd');

/** Rentang default: tanggal 1 sampai tanggal terakhir bulan berjalan */
export const currentMonthFilters = (now: Date = new Date()): ReportFilters => ({
    from: toDateKey(startOfMonth(now)),
    to: toDateKey(endOfMonth(now)),
});

/**
 * Query untuk router.get. Tanpa parameter = bulan berjalan (default server), `range=all` = semua tanggal,
 * `from`/`to` = rentang lain. Halaman 1 tidak dikirim, sehingga mengganti filter kembali ke halaman pertama.
 *
 * @example toQuery({ from: null, to: null }, 2) // { range: 'all', page: 2 }
 */
export function toQuery(filters: ReportFilters, page = 1, now: Date = new Date()): ListQuery {
    const query: ListQuery = {};
    const month = currentMonthFilters(now);

    if (!filters.from) {
        query.range = 'all';
    } else if (filters.from !== month.from || filters.to !== month.to) {
        query.from = filters.from;
        if (filters.to) query.to = filters.to;
    }

    if (page > 1) query.page = page;

    return query;
}
