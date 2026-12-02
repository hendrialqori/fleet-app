import { format } from 'date-fns';

import type { ListQuery } from '@/hooks/use-list-visit';

// Filter diproses di server (App\Http\Requests\FindingReport\FindingReportIndexRequest); di sini hanya bentuk query string-nya

// Filter yang sedang aktif, dikirim balik oleh server sebagai prop `filters`
export type ReportFilters = {
    // Tanggal dibuat yyyy-MM-dd; from null = semua tanggal (default)
    from: string | null;
    to: string | null;
};

export const DEFAULT_FILTERS: ReportFilters = { from: null, to: null };

export const toDateKey = (date: Date) => format(date, 'yyyy-MM-dd');

export const isFiltered = (filters: ReportFilters) => filters.from !== null;

/**
 * Query untuk router.get; tanpa rentang dan halaman 1 tidak dikirim,
 * sehingga mengganti filter selalu kembali ke halaman pertama.
 *
 * @example toQuery({ from: '2026-11-01', to: '2026-11-30' }, 2) // { from: '2026-11-01', to: '2026-11-30', page: 2 }
 */
export function toQuery(filters: ReportFilters, page = 1): ListQuery {
    const query: ListQuery = {};

    if (filters.from) query.from = filters.from;
    if (filters.from && filters.to) query.to = filters.to;
    if (page > 1) query.page = page;

    return query;
}
