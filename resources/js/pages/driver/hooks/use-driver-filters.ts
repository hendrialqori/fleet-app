import { useMemo, useState } from 'react';

import { useDebouncedValue } from '@/hooks/use-debounced-value';
import { useUrlSearch } from '@/hooks/use-url-search';
import type { Driver } from '@/types/driver';
import { DEFAULT_FILTERS, filterDrivers, filtersToSearch, parseFilters, type DriverTab } from '../lib/filters';

// Jeda sebelum kata kunci pencarian diterapkan
const SEARCH_DEBOUNCE_MS = 200;

/**
 * Filter tabel pengemudi (tab status aktif, pencarian nama/username) beserta hasilnya.
 * Filter disimpan di URL (?tab=&q=) agar bisa dibagikan dan bertahan saat refresh.
 *
 * @example
 * const filters = useDriverFilters(drivers);
 * <DriverTable drivers={filters.rows} ... />
 */
export function useDriverFilters(drivers: Driver[]) {
    // Nilai awal dibaca sekali dari URL
    const [initialFilters] = useState(() => parseFilters(window.location.search));
    const [tab, setTab] = useState<DriverTab>(initialFilters.tab);
    const [query, setQuery] = useState(initialFilters.q);
    const debouncedQuery = useDebouncedValue(query, SEARCH_DEBOUNCE_MS);

    const filters = useMemo(() => ({ tab, q: debouncedQuery }), [tab, debouncedQuery]);
    const { rows, counts } = useMemo(() => filterDrivers(drivers, filters), [drivers, filters]);
    const isFiltered = filters.tab !== DEFAULT_FILTERS.tab || filters.q.trim() !== '';

    useUrlSearch(filtersToSearch(filters));

    const resetFilters = () => {
        setTab(DEFAULT_FILTERS.tab);
        setQuery(DEFAULT_FILTERS.q);
    };

    return {
        tab,
        setTab,
        // Nilai input pencarian (langsung); hasil filter memakai versi yang sudah di-debounce
        query,
        setQuery,
        rows,
        counts,
        isFiltered,
        resetFilters,
    };
}
