// Bentuk data notifikasi untuk NotificationMenu (backend belum ada; sementara memakai data contoh)

// Jenis notifikasi menentukan ikon & warnanya
export type NotificationType = 'driver_log_incomplete' | 'driver_pending' | 'finding_report' | 'info';

export type AppNotification = {
    id: number | string;
    type: NotificationType;
    title: string;
    description?: string;
    created_at: string; // ISO datetime
    // false = belum dibaca (ditandai titik merah & dihitung di badge lonceng)
    read: boolean;
    // Halaman tujuan saat notifikasi diklik, contoh "/driver-logs?from=2026-11-21"
    url?: string;
};
