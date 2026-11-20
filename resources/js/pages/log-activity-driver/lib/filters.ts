import { format } from 'date-fns';

// Filter diproses di server (App\Http\Requests\ActivityLog\ActivityLogIndexRequest); di sini hanya bentuk query string-nya

export type RefuelTab = 'all' | 'refueled' | 'not-refueled';

export const REFUEL_TABS: { value: RefuelTab; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'refueled', label: 'Mengisi' },
    { value: 'not-refueled', label: 'Tidak mengisi' },
];

// Filter yang sedang aktif, dikirim balik oleh server sebagai prop `filters`
export type LogFilters = {
    tab: RefuelTab;
    // Tanggal yyyy-MM-dd; null = tanpa batas
    from: string | null;
    to: string | null;
    // No polisi yang dipilih; kosong = semua kendaraan
    plates: string[];
};

export const DEFAULT_FILTERS: LogFilters = { tab: 'all', from: null, to: null, plates: [] };

export const toDateKey = (date: Date) => format(date, 'yyyy-MM-dd');

export const isFiltered = (filters: LogFilters) => filters.tab !== 'all' || filters.from !== null || filters.plates.length > 0;

/**
 * Query untuk router.get; nilai default tidak dikirim agar URL tetap pendek.
 * Halaman 1 juga tidak dikirim, sehingga mengganti filter selalu kembali ke halaman pertama.
 *
 * @example toQuery({ tab: 'refueled', from: null, to: null, plates: ['KB 8546 YL'] }, 2)
 * // { tab: 'refueled', plates: ['KB 8546 YL'], page: 2 }
 */
export function toQuery(filters: LogFilters, page = 1): Record<string, string | number | string[]> {
    const query: Record<string, string | number | string[]> = {};

    if (filters.tab !== 'all') query.tab = filters.tab;
    if (filters.from) query.from = filters.from;
    if (filters.from && filters.to) query.to = filters.to;
    if (filters.plates.length > 0) query.plates = filters.plates;
    if (page > 1) query.page = page;

    return query;
}
