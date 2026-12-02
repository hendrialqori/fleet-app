import type { ListQuery } from '@/hooks/use-list-visit';

// Filter diproses di server (App\Http\Requests\Vehicle\VehicleIndexRequest); di sini hanya bentuk query string-nya

// Nilai filter lokasi: semua lokasi, kendaraan tanpa lokasi, atau id lokasi (string)
export const ALL_LOCATIONS = 'all';
export const NO_LOCATION = 'none';

// Filter yang sedang aktif, dikirim balik oleh server sebagai prop `filters`
export type VehicleFilters = {
    // Cocok dengan nomor polisi atau merek & model, tanpa memperhatikan spasi
    q: string;
    location: string;
};

export const DEFAULT_FILTERS: VehicleFilters = { q: '', location: ALL_LOCATIONS };

export const isFiltered = (filters: VehicleFilters) => filters.q !== '' || filters.location !== ALL_LOCATIONS;

/**
 * Query untuk router.get; nilai default dan halaman 1 tidak dikirim,
 * sehingga mengganti filter selalu kembali ke halaman pertama.
 *
 * @example toQuery({ q: 'kb8082', location: 'none' }, 2) // { q: 'kb8082', location: 'none', page: 2 }
 */
export function toQuery(filters: VehicleFilters, page = 1): ListQuery {
    const query: ListQuery = {};

    if (filters.q) query.q = filters.q;
    if (filters.location !== ALL_LOCATIONS) query.location = filters.location;
    if (page > 1) query.page = page;

    return query;
}
