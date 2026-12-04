import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

// Label aksi log aktivitas; aksi lain ditampilkan apa adanya
const ACTION_LABELS: Record<string, string> = {
    create: 'Tambah',
    update: 'Ubah',
    delete: 'Hapus',
    login: 'Login',
    logout: 'Logout',
    approve: 'Approve',
    reject: 'Tolak',
    complete: 'Selesai',
};

const ACTION_CLASSES: Record<string, string> = {
    create: 'bg-[#E7F6EE] text-[#12703F]',
    update: 'bg-[#E8F0FE] text-[#1A56C4]',
    delete: 'bg-[#FDECEC] text-[#B42318]',
};

/**
 * Badge aksi log aktivitas (Tambah hijau, Ubah biru, Hapus merah, lainnya abu-abu).
 *
 * @example <ActivityActionBadge action={log.action} />
 */
export function ActivityActionBadge({ action, className }: { action: string; className?: string }) {
    return <Badge className={cn(ACTION_CLASSES[action] ?? 'bg-muted text-muted-foreground', className)}>{ACTION_LABELS[action] ?? action}</Badge>;
}
