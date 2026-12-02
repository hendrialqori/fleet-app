import { useListVisit } from '@/hooks/use-list-visit';
import { useSearchInput } from '@/hooks/use-search-input';
import { DEFAULT_FILTERS, toQuery, type LocationFilters } from '../lib/filters';

/**
 * Pencarian (nama, alamat) dan halaman tabel lokasi. Pemfilteran dan pagination dilakukan di server:
 * setiap perubahan mengirim query param lewat router.get, lalu server mengirim `locations` dan `filters` baru.
 *
 * @param filters filter yang sedang aktif, dari prop `filters` server
 */
export function useLocationFilters(filters: LocationFilters) {
    const { visit, loading } = useListVisit('locations.index', toQuery, ['locations', 'filters']);
    const search = useSearchInput(filters.q, (q) => visit({ ...filters, q }));

    return {
        // Nilai input pencarian (langsung); dikirim ke server setelah berhenti mengetik
        query: search.value,
        setQuery: search.setValue,
        isFiltered: filters.q !== '',
        loading,
        setPage: (page: number) => visit(filters, page),
        resetFilters: () => {
            search.clear();
            visit(DEFAULT_FILTERS);
        },
    };
}
