import type { ListQuery } from '@/hooks/use-list-visit';

// Filter diproses di server (App\Http\Requests\Location\LocationIndexRequest); di sini hanya bentuk query string-nya

// Filter yang sedang aktif, dikirim balik oleh server sebagai prop `filters`
export type LocationFilters = {
    // Cocok dengan nama atau alamat
    q: string;
};

export const DEFAULT_FILTERS: LocationFilters = { q: '' };

/**
 * Query untuk router.get; pencarian kosong dan halaman 1 tidak dikirim.
 *
 * @example toQuery({ q: 'pontianak' }, 2) // { q: 'pontianak', page: 2 }
 */
export function toQuery(filters: LocationFilters, page = 1): ListQuery {
    const query: ListQuery = {};

    if (filters.q) query.q = filters.q;
    if (page > 1) query.page = page;

    return query;
}
