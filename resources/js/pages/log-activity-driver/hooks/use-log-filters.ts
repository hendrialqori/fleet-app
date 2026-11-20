import { usePage } from '@inertiajs/react';
import { parseISO } from 'date-fns';
import { useEffect, useMemo, useState } from 'react';

import type { DateRange } from '@/components/date-range-picker';
import type { ActivityLog } from '@/types/activity-log';
import type { NoPolisiSelection } from '../components/no-polisi-filter';
import { DEFAULT_FILTERS, filterLogs, filtersToSearch, parseFilters, toDateKey, type RefuelTab } from '../lib/filters';

/**
 * Filter tabel log aktivitas (tab pengisian BBM, rentang tanggal, no polisi) beserta hasilnya.
 * Filter disimpan di URL (?tab=&from=&to=&plate=) agar bisa dibagikan dan bertahan saat refresh.
 *
 * @example
 * const filters = useLogFilters(logs);
 * <LogToolbar tab={filters.tab} onTabChange={filters.setTab} ... />
 * <LogTable logs={filters.rows} ... />
 */
export function useLogFilters(logs: ActivityLog[]) {
    const page = usePage();

    // Nilai awal dibaca sekali dari URL
    const [initialFilters] = useState(() => parseFilters(window.location.search));
    const [tab, setTab] = useState<RefuelTab>(initialFilters.tab);
    const [from, setFrom] = useState(initialFilters.from);
    const [to, setTo] = useState(initialFilters.to);
    const [plates, setPlateList] = useState(initialFilters.plates);

    const filters = useMemo(() => ({ tab, from, to, plates }), [tab, from, to, plates]);
    const { rows, counts } = useMemo(() => filterLogs(logs, filters), [logs, filters]);
    const isFiltered = tab !== DEFAULT_FILTERS.tab || from !== null || plates.length > 0;

    // Bentuk nilai untuk komponen filter: DateRangePicker memakai Date, NoPolisiFilter memakai "all"
    const range: DateRange | undefined = from ? { from: parseISO(from), to: to ? parseISO(to) : undefined } : undefined;
    const plateSelection: NoPolisiSelection = plates.length > 0 ? plates : 'all';

    // Tulis filter ke URL tanpa kunjungan baru. history.state milik Inertia dipertahankan;
    // page.url ikut dipantau karena redirect setelah aksi menghapus query string.
    useEffect(() => {
        const target = window.location.pathname + filtersToSearch(filters);

        if (target === window.location.pathname + window.location.search) return;

        window.history.replaceState(window.history.state, '', target);
    }, [filters, page.url]);

    const setRange = (next: DateRange | undefined) => {
        setFrom(next?.from ? toDateKey(next.from) : null);
        setTo(next?.to ? toDateKey(next.to) : null);
    };

    const setPlates = (selection: NoPolisiSelection) => setPlateList(selection === 'all' ? [] : selection);

    const resetFilters = () => {
        setTab(DEFAULT_FILTERS.tab);
        setRange(undefined);
        setPlateList(DEFAULT_FILTERS.plates);
    };

    return {
        tab,
        setTab,
        range,
        setRange,
        plateSelection,
        setPlates,
        rows,
        counts,
        isFiltered,
        resetFilters,
    };
}
