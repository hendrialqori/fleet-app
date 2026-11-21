import { useMemo, useState } from 'react';

import { useDebouncedValue } from '@/hooks/use-debounced-value';
import { useUrlSearch } from '@/hooks/use-url-search';
import type { LocationOption } from '@/types/location';
import type { Vehicle } from '@/types/vehicle';
import { DEFAULT_FILTERS, filtersToSearch, filterVehicles, parseFilters } from '../lib/filters';

// Jeda sebelum kata kunci pencarian diterapkan
const SEARCH_DEBOUNCE_MS = 200;

/**
 * Pencarian (nomor polisi, merek & model) dan filter lokasi tabel kendaraan beserta hasilnya.
 * Filter disimpan di URL (?q=&location=) agar bisa dibagikan dan bertahan saat refresh.
 *
 * @example
 * const filters = useVehicleFilters(vehicles, locations);
 * <VehicleTable vehicles={filters.rows} ... />
 */
export function useVehicleFilters(vehicles: Vehicle[], locations: LocationOption[]) {
    const [initial] = useState(() =>
        parseFilters(
            window.location.search,
            locations.map((location) => location.id),
        ),
    );
    const [query, setQuery] = useState(initial.q);
    const [location, setLocation] = useState(initial.location);
    const debouncedQuery = useDebouncedValue(query, SEARCH_DEBOUNCE_MS);

    const filters = useMemo(() => ({ q: debouncedQuery, location }), [debouncedQuery, location]);
    const rows = useMemo(() => filterVehicles(vehicles, filters), [vehicles, filters]);
    const isFiltered = filters.q.trim() !== '' || filters.location !== DEFAULT_FILTERS.location;

    useUrlSearch(filtersToSearch(filters));

    return {
        // Nilai input pencarian (langsung); hasil filter memakai versi yang sudah di-debounce
        query,
        setQuery,
        location,
        setLocation,
        rows,
        isFiltered,
        resetFilters: () => {
            setQuery(DEFAULT_FILTERS.q);
            setLocation(DEFAULT_FILTERS.location);
        },
    };
}
