import { useListVisit } from '@/hooks/use-list-visit';
import { useSearchInput } from '@/hooks/use-search-input';
import { DEFAULT_FILTERS, isFiltered, toQuery, type DriverFilters, type DriverTab } from '../lib/filters';

/**
 * Filter & halaman tabel pengemudi (tab status aktif, pencarian nama/username). Pemfilteran dan pagination
 * dilakukan di server: setiap perubahan mengirim query param lewat router.get, lalu server mengirim
 * `drivers`, `counts`, dan `filters` yang baru.
 *
 * @param filters filter yang sedang aktif, dari prop `filters` server
 * @example
 * const filters = useDriverFilters(props.filters);
 * <FilterTabs value={filters.tab} onChange={filters.setTab} ... />
 */
export function useDriverFilters(filters: DriverFilters) {
    const { visit, loading } = useListVisit('drivers.index', toQuery, ['drivers', 'counts', 'filters']);
    const search = useSearchInput(filters.q, (q) => visit({ ...filters, q }));

    return {
        tab: filters.tab,
        // Nilai input pencarian (langsung); dikirim ke server setelah berhenti mengetik
        query: search.value,
        setQuery: search.setValue,
        isFiltered: isFiltered(filters),
        loading,
        setTab: (tab: DriverTab) => visit({ ...filters, tab }),
        setPage: (page: number) => visit(filters, page),
        resetFilters: () => {
            search.clear();
            visit(DEFAULT_FILTERS);
        },
    };
}
