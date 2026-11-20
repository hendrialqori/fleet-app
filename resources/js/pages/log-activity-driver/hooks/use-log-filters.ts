import { router } from '@inertiajs/react';
import { parseISO } from 'date-fns';
import { useState } from 'react';

import type { DateRange } from '@/components/date-range-picker';
import type { NoPolisiSelection } from '../components/no-polisi-filter';
import { DEFAULT_FILTERS, isFiltered, toDateKey, toQuery, type LogFilters, type RefuelTab } from '../lib/filters';

/**
 * Filter & halaman tabel log aktivitas. Pemfilteran dan pagination dilakukan di server:
 * setiap perubahan cukup mengirim query param lewat router.get, lalu server mengirim
 * `logs`, `counts`, dan `filters` yang baru. URL ikut berubah sehingga bisa dibagikan.
 *
 * @param filters filter yang sedang aktif, dari prop `filters` server
 * @example
 * const filters = useLogFilters(props.filters);
 * <LogToolbar tab={filters.tab} onTabChange={filters.setTab} ... />
 */
export function useLogFilters(filters: LogFilters) {
    const [loading, setLoading] = useState(false);

    const visit = (next: LogFilters, page = 1) =>
        router.get(route('activity-logs.index'), toQuery(next, page), {
            preserveState: true,
            preserveScroll: true,
            // Daftar kendaraan tidak berubah saat filter berganti
            only: ['logs', 'counts', 'filters'],
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });

    // Bentuk nilai untuk komponen filter: DateRangePicker memakai Date, NoPolisiFilter memakai "all"
    const range: DateRange | undefined = filters.from
        ? { from: parseISO(filters.from), to: filters.to ? parseISO(filters.to) : undefined }
        : undefined;
    const plateSelection: NoPolisiSelection = filters.plates.length > 0 ? filters.plates : 'all';

    return {
        tab: filters.tab,
        range,
        plateSelection,
        isFiltered: isFiltered(filters),
        // true selama request filter/halaman berjalan
        loading,
        setTab: (tab: RefuelTab) => visit({ ...filters, tab }),
        setRange: (next: DateRange | undefined) =>
            visit({ ...filters, from: next?.from ? toDateKey(next.from) : null, to: next?.to ? toDateKey(next.to) : null }),
        setPlates: (selection: NoPolisiSelection) => visit({ ...filters, plates: selection === 'all' ? [] : selection }),
        setPage: (page: number) => visit(filters, page),
        resetFilters: () => visit(DEFAULT_FILTERS),
    };
}
