import { useCallback, useEffect, useRef, useState } from 'react';

import type { ActivityLogEntry } from '@/types/activity-log';
import type { Paginated } from '@/types/pagination';

type ActivityLogState = {
    logs: ActivityLogEntry[];
    page: number;
    lastPage: number;
    total: number;
};

const EMPTY: ActivityLogState = { logs: [], page: 0, lastPage: 1, total: 0 };

/**
 * Memuat log aktivitas berhalaman dari route JSON (mis. route('users.activity-logs.index', id)).
 * Dimuat ulang dari halaman 1 setiap kali `url` berganti dari null ke sebuah URL (panel dibuka);
 * `loadMore` menambahkan halaman berikutnya di bawahnya.
 */
export function useActivityLogs(url: string | null) {
    const [state, setState] = useState<ActivityLogState>(EMPTY);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(false);
    const request = useRef<AbortController | null>(null);

    const load = useCallback(
        async (page: number) => {
            if (!url) return;

            // Batalkan request sebelumnya agar hasil lama tidak menimpa hasil baru
            request.current?.abort();
            const controller = new AbortController();
            request.current = controller;

            setLoading(true);
            setError(false);

            try {
                const response = await fetch(`${url}?page=${page}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    signal: controller.signal,
                });

                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const body = (await response.json()) as Paginated<ActivityLogEntry>;

                setState((current) => ({
                    logs: page === 1 ? body.data : [...current.logs, ...body.data],
                    page: body.current_page,
                    lastPage: body.last_page,
                    total: body.total,
                }));
            } catch {
                if (!controller.signal.aborted) setError(true);
            } finally {
                if (!controller.signal.aborted) setLoading(false);
            }
        },
        [url],
    );

    useEffect(() => {
        if (!url) return;

        setState(EMPTY);
        load(1);

        return () => request.current?.abort();
    }, [url, load]);

    return {
        ...state,
        loading,
        error,
        hasMore: state.page < state.lastPage,
        // Halaman berikutnya; setelah gagal, memuat ulang halaman yang gagal (halaman 1 jika belum ada data)
        loadMore: () => load(state.page + 1),
    };
}

export type ActivityLogsState = ReturnType<typeof useActivityLogs>;
