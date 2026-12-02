import { router } from '@inertiajs/react';
import { format, parseISO } from 'date-fns';
import { useState } from 'react';

import type { DateRange } from '@/components/date-range-picker';
import { DEFAULT_FILTERS, isFiltered, toQuery, type ServiceRequestFilters, type StatusTab } from '../lib/filters';

const toDateKey = (date: Date) => format(date, 'yyyy-MM-dd');

/**
 * Filter & halaman tabel pengajuan service. Pemfilteran dan pagination dilakukan di server:
 * setiap perubahan mengirim query param lewat router.get, lalu server mengirim `requests`,
 * `counts`, dan `filters` yang baru. URL ikut berubah sehingga bisa dibagikan.
 *
 * @param filters filter yang sedang aktif, dari prop `filters` server
 */
export function useServiceRequestFilters(filters: ServiceRequestFilters) {
    const [loading, setLoading] = useState(false);

    const visit = (next: ServiceRequestFilters, page = 1) =>
        router.get(route('service-requests.index'), toQuery(next, page), {
            preserveState: true,
            preserveScroll: true,
            only: ['requests', 'counts', 'filters'],
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });

    const range: DateRange | undefined = filters.from
        ? { from: parseISO(filters.from), to: filters.to ? parseISO(filters.to) : undefined }
        : undefined;

    return {
        tab: filters.tab,
        range,
        isFiltered: isFiltered(filters),
        // true selama request filter/halaman berjalan
        loading,
        setTab: (tab: StatusTab) => visit({ ...filters, tab }),
        setRange: (next: DateRange | undefined) =>
            visit({ ...filters, from: next?.from ? toDateKey(next.from) : null, to: next?.to ? toDateKey(next.to) : null }),
        setPage: (page: number) => visit(filters, page),
        resetFilters: () => visit(DEFAULT_FILTERS),
    };
}
