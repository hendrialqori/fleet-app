import { parseISO } from 'date-fns';
import { History, LoaderCircle } from 'lucide-react';

import { ActivityActionBadge } from '@/components/activity-action-badge';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import type { ActivityLogsState } from '@/hooks/use-activity-logs';
import { formatDateTime, formatRelative } from '@/lib/format';

/**
 * Isi daftar log aktivitas dari useActivityLogs(): skeleton saat pertama dimuat, kosong, daftar (terbaru di atas),
 * pesan gagal, dan tombol "Muat lebih banyak". Dipakai ActivityLogSheet dan kolom "Aktivitas saya" di Profil.
 */
export function ActivityLogList({ logs, loading, error, hasMore, loadMore }: ActivityLogsState) {
    const firstLoad = loading && logs.length === 0;

    return (
        <>
            {firstLoad ? (
                <ul className="divide-y divide-[#F0F0F2]">
                    {Array.from({ length: 6 }, (_, index) => (
                        <li key={index} className="space-y-2 px-4 py-3">
                            <Skeleton className="h-4 w-16" />
                            <Skeleton className="h-4 w-full" />
                            <Skeleton className="h-3 w-32" />
                        </li>
                    ))}
                </ul>
            ) : logs.length === 0 && !error ? (
                <EmptyState icon={History} title="Belum ada aktivitas" description="Aktivitas akan muncul di sini setelah ada perubahan data." />
            ) : (
                <ul className="divide-y divide-[#F0F0F2]">
                    {logs.map((log) => {
                        const date = parseISO(log.created_at);

                        return (
                            <li key={log.id} className="space-y-1.5 px-4 py-3">
                                <ActivityActionBadge action={log.action} />
                                <p className="text-sm leading-relaxed">{log.description}</p>
                                <p className="text-muted-foreground text-xs">
                                    <time dateTime={log.created_at}>{formatDateTime(date)}</time> · {formatRelative(date)}
                                </p>
                            </li>
                        );
                    })}
                </ul>
            )}

            {error && (
                <div className="flex flex-col items-center gap-2 px-4 py-6 text-center">
                    <p className="text-muted-foreground text-sm">Gagal memuat log aktivitas.</p>
                    <Button type="button" variant="outline" size="sm" onClick={loadMore}>
                        Coba lagi
                    </Button>
                </div>
            )}

            {hasMore && !error && logs.length > 0 && (
                <div className="px-4 py-4">
                    <Button type="button" variant="outline" className="w-full" onClick={loadMore} disabled={loading}>
                        {loading && <LoaderCircle className="animate-spin" data-icon="inline-start" />}
                        Muat lebih banyak
                    </Button>
                </div>
            )}
        </>
    );
}
