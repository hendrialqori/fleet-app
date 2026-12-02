import { useListVisit } from '@/hooks/use-list-visit';
import { useSearchInput } from '@/hooks/use-search-input';
import { DEFAULT_FILTERS, isFiltered, toQuery, type VehicleFilters } from '../lib/filters';

/**
 * Pencarian (nomor polisi, merek & model), filter lokasi, dan halaman tabel kendaraan. Pemfilteran dan
 * pagination dilakukan di server: setiap perubahan mengirim query param lewat router.get, lalu server
 * mengirim `vehicles` dan `filters` yang baru.
 *
 * @param filters filter yang sedang aktif, dari prop `filters` server
 * @example
 * const filters = useVehicleFilters(props.filters);
 * <VehicleToolbar query={filters.query} onQueryChange={filters.setQuery} ... />
 */
export function useVehicleFilters(filters: VehicleFilters) {
    const { visit, loading } = useListVisit('vehicles.index', toQuery, ['vehicles', 'filters']);
    const search = useSearchInput(filters.q, (q) => visit({ ...filters, q }));

    return {
        // Nilai input pencarian (langsung); dikirim ke server setelah berhenti mengetik
        query: search.value,
        setQuery: search.setValue,
        location: filters.location,
        isFiltered: isFiltered(filters),
        loading,
        setLocation: (location: string) => visit({ ...filters, location }),
        setPage: (page: number) => visit(filters, page),
        resetFilters: () => {
            search.clear();
            visit(DEFAULT_FILTERS);
        },
    };
}
