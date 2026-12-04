import { ActivityLogList } from '@/components/activity-log-list';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useActivityLogs } from '@/hooks/use-activity-logs';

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
    const activity = useActivityLogs(open ? url : null);
    const firstLoad = activity.loading && activity.logs.length === 0;

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent className="w-full gap-0 sm:max-w-md">
                <SheetHeader className="border-b pr-12">
                    <SheetTitle>Log aktivitas {title}</SheetTitle>
                    <SheetDescription>
                        {description ? `${description} · ` : ''}
                        {firstLoad ? 'Memuat...' : `${activity.total} aktivitas`}
                    </SheetDescription>
                </SheetHeader>

                <div className="flex-1 overflow-y-auto">
                    <ActivityLogList {...activity} />
                </div>
            </SheetContent>
        </Sheet>
    );
}
