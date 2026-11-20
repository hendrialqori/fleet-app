import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * Tulis query string filter ke URL tanpa kunjungan Inertia baru, agar filter bisa dibagikan
 * dan bertahan saat refresh. history.state milik Inertia dipertahankan, dan page.url ikut
 * dipantau karena redirect setelah aksi (mis. kembali ke /users) menghapus query string.
 *
 * @param search query string lengkap dengan "?" (atau "" untuk tanpa filter)
 * @example useUrlSearch(filtersToSearch(filters));
 */
export function useUrlSearch(search: string) {
    const page = usePage();

    useEffect(() => {
        const target = window.location.pathname + search;

        if (target === window.location.pathname + window.location.search) return;

        window.history.replaceState(window.history.state, '', target);
    }, [search, page.url]);
}
