import { usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';

import { useDebouncedValue } from '@/hooks/use-debounced-value';
import type { Role, User } from '@/types/rbac';
import { ALL_ROLES, DEFAULT_FILTERS, filtersToSearch, filterUsers, parseFilters, type StatusTab } from '../lib/filters';

// Jeda sebelum kata kunci pencarian diterapkan
const SEARCH_DEBOUNCE_MS = 200;

/**
 * Filter tabel user (tab status, pencarian, role) beserta hasilnya.
 * Filter disimpan di URL (?tab=&q=&role=) agar bisa dibagikan dan bertahan saat refresh.
 *
 * @example
 * const filters = useUserFilters(users, roles);
 * <UserToolbar tab={filters.tab} onTabChange={filters.setTab} ... />
 * <UserTable users={filters.rows} ... />
 */
export function useUserFilters(users: User[], roles: Role[]) {
    const page = usePage();

    // Nilai awal dibaca sekali dari URL; role yang tidak dikenal dianggap "semua role"
    const [initialFilters] = useState(() => parseFilters(window.location.search));
    const [tab, setTab] = useState<StatusTab>(initialFilters.tab);
    const [query, setQuery] = useState(initialFilters.q);
    const [role, setRole] = useState(roles.some((item) => item.name === initialFilters.role) ? initialFilters.role : ALL_ROLES);
    const debouncedQuery = useDebouncedValue(query, SEARCH_DEBOUNCE_MS);

    const roleId = roles.find((item) => item.name === role)?.id ?? null;
    const filters = useMemo(() => ({ tab, q: debouncedQuery, role }), [tab, debouncedQuery, role]);
    const { rows, counts } = useMemo(() => filterUsers(users, filters, roleId), [users, filters, roleId]);
    const isFiltered = filters.tab !== DEFAULT_FILTERS.tab || filters.q.trim() !== '' || filters.role !== ALL_ROLES;

    // Tulis filter ke URL tanpa kunjungan baru. history.state milik Inertia dipertahankan;
    // page.url ikut dipantau karena redirect setelah aksi (mis. /users) menghapus query string.
    useEffect(() => {
        const target = window.location.pathname + filtersToSearch(filters);

        if (target === window.location.pathname + window.location.search) return;

        window.history.replaceState(window.history.state, '', target);
    }, [filters, page.url]);

    const resetFilters = () => {
        setTab(DEFAULT_FILTERS.tab);
        setQuery(DEFAULT_FILTERS.q);
        setRole(ALL_ROLES);
    };

    return {
        tab,
        setTab,
        // Nilai input pencarian (langsung); hasil filter memakai versi yang sudah di-debounce
        query,
        setQuery,
        role,
        setRole,
        rows,
        counts,
        isFiltered,
        resetFilters,
    };
}
