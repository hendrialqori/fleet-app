import { useMemo, useState } from 'react';

import { useDebouncedValue } from '@/hooks/use-debounced-value';
import { useUrlSearch } from '@/hooks/use-url-search';
import type { Location } from '@/types/location';
import { DEFAULT_FILTERS, filterLocations, filtersToSearch, parseFilters } from '../lib/filters';

// Jeda sebelum kata kunci pencarian diterapkan
const SEARCH_DEBOUNCE_MS = 200;

/**
 * Pencarian tabel lokasi (nama, alamat) beserta hasilnya.
 * Kata kunci disimpan di URL (?q=) agar bisa dibagikan dan bertahan saat refresh.
 */
export function useLocationFilters(locations: Location[]) {
    const [query, setQuery] = useState(() => parseFilters(window.location.search).q);
    const debouncedQuery = useDebouncedValue(query, SEARCH_DEBOUNCE_MS);

    const filters = useMemo(() => ({ q: debouncedQuery }), [debouncedQuery]);
    const rows = useMemo(() => filterLocations(locations, filters), [locations, filters]);
    const isFiltered = filters.q.trim() !== '';

    useUrlSearch(filtersToSearch(filters));

    return {
        // Nilai input pencarian (langsung); hasil filter memakai versi yang sudah di-debounce
        query,
        setQuery,
        rows,
        isFiltered,
        resetFilters: () => setQuery(DEFAULT_FILTERS.q),
    };
}
