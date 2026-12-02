import type { ListQuery } from '@/hooks/use-list-visit';

// Filter diproses di server (App\Http\Requests\Driver\DriverIndexRequest); di sini hanya bentuk query string-nya

export type DriverTab = 'all' | 'active' | 'inactive';

export const DRIVER_TABS: { value: DriverTab; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Belum aktif' },
];

// Filter yang sedang aktif, dikirim balik oleh server sebagai prop `filters`
export type DriverFilters = {
    tab: DriverTab;
    q: string;
};

export const DEFAULT_FILTERS: DriverFilters = { tab: 'all', q: '' };

export const isFiltered = (filters: DriverFilters) => filters.tab !== 'all' || filters.q !== '';

/**
 * Query untuk router.get; nilai default dan halaman 1 tidak dikirim,
 * sehingga mengganti filter selalu kembali ke halaman pertama.
 *
 * @example toQuery({ tab: 'inactive', q: '' }, 2) // { tab: 'inactive', page: 2 }
 */
export function toQuery(filters: DriverFilters, page = 1): ListQuery {
    const query: ListQuery = {};

    if (filters.tab !== 'all') query.tab = filters.tab;
    if (filters.q) query.q = filters.q;
    if (page > 1) query.page = page;

    return query;
}
