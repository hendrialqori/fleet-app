import { parseISO } from 'date-fns';
import { History, LoaderCircle } from 'lucide-react';

import { ActivityActionBadge } from '@/components/activity-action-badge';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Skeleton } from '@/components/ui/skeleton';
import { useActivityLogs } from '@/hooks/use-activity-logs';
import { formatDateTime, formatRelative } from '@/lib/format';

type ActivityLogSheetProps = {
    title: string;
    description?: string;
    // Route JSON log pelaku, contoh route('users.activity-logs.index', user.id); null saat belum ada pelaku
    url: string | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Panel samping berisi log aktivitas satu user atau driver, terbaru di atas.
 * Dimuat saat dibuka, 20 per halaman dengan tombol "Muat lebih banyak".
 */
export function ActivityLogSheet({ title, description, url, open, onOpenChange }: ActivityLogSheetProps) {
    const { logs, total, loading, error, hasMore, loadMore } = useActivityLogs(open ? url : null);
    const firstLoad = loading && logs.length === 0;

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent className="w-full gap-0 sm:max-w-md">
                <SheetHeader className="border-b pr-12">
                    <SheetTitle>Log aktivitas {title}</SheetTitle>
                    <SheetDescription>
                        {description ? `${description} · ` : ''}
                        {firstLoad ? 'Memuat...' : `${total} aktivitas`}
                    </SheetDescription>
                </SheetHeader>

                <div className="flex-1 overflow-y-auto">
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
                        <EmptyState
                            icon={History}
                            title="Belum ada aktivitas"
                            description="Aktivitas akan muncul di sini setelah ada perubahan data."
                        />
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
                </div>
            </SheetContent>
        </Sheet>
    );
}
