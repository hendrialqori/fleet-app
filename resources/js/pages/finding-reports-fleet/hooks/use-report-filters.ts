import { parseISO } from 'date-fns';

import type { DateRange } from '@/components/date-range-picker';
import { useListVisit } from '@/hooks/use-list-visit';
import { DEFAULT_FILTERS, toDateKey, toQuery, type ReportFilters } from '../lib/filters';

/**
 * Filter rentang tanggal (default semua tanggal) dan halaman daftar laporan temuan. Pemfilteran dan
 * pagination dilakukan di server: setiap perubahan mengirim query param lewat router.get, lalu server
 * mengirim `reports` dan `filters` yang baru.
 *
 * @param filters filter yang sedang aktif, dari prop `filters` server
 * @example
 * const filters = useReportFilters(props.filters);
 * <DateRangePicker value={filters.range} onChange={filters.setRange} />
 */
export function useReportFilters(filters: ReportFilters) {
    const { visit, loading } = useListVisit('finding-reports.index', toQuery, ['reports', 'filters', 'has_reports']);

    // DateRangePicker memakai Date; tanpa rentang = semua tanggal
    const range: DateRange | undefined = filters.from
        ? { from: parseISO(filters.from), to: filters.to ? parseISO(filters.to) : undefined }
        : undefined;

    return {
        range,
        loading,
        setRange: (next: DateRange | undefined) =>
            visit({ from: next?.from ? toDateKey(next.from) : null, to: next?.to ? toDateKey(next.to) : null }),
        setPage: (page: number) => visit(filters, page),
        showAllDates: () => visit(DEFAULT_FILTERS),
    };
}
