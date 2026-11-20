import { parseISO } from 'date-fns';
import { useMemo, useState } from 'react';

import type { DateRange } from '@/components/date-range-picker';
import { useUrlSearch } from '@/hooks/use-url-search';
import type { FindingReport } from '../components/types';
import { filterReports, filtersToSearch, parseFilters, toDateKey } from '../lib/filters';

/**
 * Filter rentang tanggal daftar laporan temuan (default bulan berjalan) beserta hasilnya.
 * Filter disimpan di URL (?from=&to= atau ?range=all) agar bisa dibagikan dan bertahan saat refresh.
 *
 * @example
 * const filters = useReportFilters(reports);
 * <DateRangePicker value={filters.range} onChange={filters.setRange} />
 */
export function useReportFilters(reports: FindingReport[]) {
    const [filters, setFilters] = useState(() => parseFilters(window.location.search));

    const rows = useMemo(() => filterReports(reports, filters), [reports, filters]);

    useUrlSearch(filtersToSearch(filters));

    // DateRangePicker memakai Date; tanpa rentang = semua tanggal
    const range: DateRange | undefined = filters.from
        ? { from: parseISO(filters.from), to: filters.to ? parseISO(filters.to) : undefined }
        : undefined;

    const setRange = (next: DateRange | undefined) =>
        setFilters({ from: next?.from ? toDateKey(next.from) : null, to: next?.to ? toDateKey(next.to) : null });

    return {
        range,
        setRange,
        rows,
        showAllDates: () => setFilters({ from: null, to: null }),
    };
}
