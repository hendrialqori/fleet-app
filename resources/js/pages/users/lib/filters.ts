import type { ListQuery } from '@/hooks/use-list-visit';

// Filter diproses di server (App\Http\Requests\Rbac\UserIndexRequest); di sini hanya bentuk query string-nya

export type StatusTab = 'all' | 'active' | 'inactive';

export const STATUS_TABS: { value: StatusTab; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Belum aktif' },
];

// Nilai filter role saat tidak memfilter role apa pun
export const ALL_ROLES = 'all';

// Filter yang sedang aktif, dikirim balik oleh server sebagai prop `filters`
export type UserFilters = {
    tab: StatusTab;
    q: string;
    // Nama role, atau ALL_ROLES
    role: string;
};

export const DEFAULT_FILTERS: UserFilters = { tab: 'all', q: '', role: ALL_ROLES };

export const isFiltered = (filters: UserFilters) => filters.tab !== 'all' || filters.q !== '' || filters.role !== ALL_ROLES;

/**
 * Query untuk router.get; nilai default dan halaman 1 tidak dikirim,
 * sehingga mengganti filter selalu kembali ke halaman pertama.
 *
 * @example toQuery({ tab: 'active', q: 'budi', role: 'all' }, 2) // { tab: 'active', q: 'budi', page: 2 }
 */
export function toQuery(filters: UserFilters, page = 1): ListQuery {
    const query: ListQuery = {};

    if (filters.tab !== 'all') query.tab = filters.tab;
    if (filters.q) query.q = filters.q;
    if (filters.role !== ALL_ROLES) query.role = filters.role;
    if (page > 1) query.page = page;

    return query;
}
