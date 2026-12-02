import { useListVisit } from '@/hooks/use-list-visit';
import { useSearchInput } from '@/hooks/use-search-input';
import { DEFAULT_FILTERS, isFiltered, toQuery, type StatusTab, type UserFilters } from '../lib/filters';

/**
 * Filter & halaman tabel user (tab status, pencarian, role). Pemfilteran dan pagination dilakukan di server:
 * setiap perubahan mengirim query param lewat router.get, lalu server mengirim `users`, `counts`, dan `filters` baru.
 *
 * @param filters filter yang sedang aktif, dari prop `filters` server
 * @example
 * const filters = useUserFilters(props.filters);
 * <UserToolbar tab={filters.tab} onTabChange={filters.setTab} ... />
 */
export function useUserFilters(filters: UserFilters) {
    const { visit, loading } = useListVisit('users.index', toQuery, ['users', 'counts', 'filters']);
    const search = useSearchInput(filters.q, (q) => visit({ ...filters, q }));

    return {
        tab: filters.tab,
        role: filters.role,
        // Nilai input pencarian (langsung); dikirim ke server setelah berhenti mengetik
        query: search.value,
        setQuery: search.setValue,
        isFiltered: isFiltered(filters),
        loading,
        setTab: (tab: StatusTab) => visit({ ...filters, tab }),
        setRole: (role: string) => visit({ ...filters, role }),
        setPage: (page: number) => visit(filters, page),
        resetFilters: () => {
            search.clear();
            visit(DEFAULT_FILTERS);
        },
    };
}
