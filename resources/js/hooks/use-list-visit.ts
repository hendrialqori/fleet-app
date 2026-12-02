import { router } from '@inertiajs/react';
import { useState } from 'react';

// Query string halaman daftar; nilai default sebaiknya tidak dikirim agar URL tetap pendek
export type ListQuery = Record<string, string | number | string[]>;

/**
 * Muat ulang halaman daftar yang difilter & dipaginasi di server dengan filter/halaman baru.
 * URL ikut berubah sehingga bisa dibagikan, dan state komponen (dialog, input pencarian) dipertahankan.
 *
 * @param routeName nama route index, contoh "drivers.index"
 * @param toQuery ubah filter + halaman menjadi query string (halaman 1 tidak perlu dikirim)
 * @param only prop yang dimuat ulang, contoh ["drivers", "counts", "filters"]
 * @example
 * const { visit, loading } = useListVisit('drivers.index', toQuery, ['drivers', 'counts', 'filters']);
 * visit({ ...filters, tab: 'active' });
 */
export function useListVisit<F>(routeName: string, toQuery: (filters: F, page: number) => ListQuery, only: string[]) {
    const [loading, setLoading] = useState(false);

    const visit = (filters: F, page = 1) =>
        router.get(route(routeName), toQuery(filters, page), {
            preserveState: true,
            preserveScroll: true,
            only,
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });

    // loading: true selama request filter/halaman berjalan (tabel diredupkan)
    return { visit, loading };
}
