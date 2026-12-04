// Notifikasi menu lonceng, dikirim HandleInertiaRequests (shared prop `notifications`)

// Jenis notifikasi menentukan ikon & warnanya; jenis lain yang belum dikenal tampil sebagai 'info'
export type NotificationType =
    | 'driver_log_created'
    | 'driver_log_incomplete'
    | 'driver_pending'
    | 'finding_report'
    | 'service_request_created'
    | 'service_request_approved'
    | 'service_request_rejected'
    | 'info';

export type AppNotification = {
    id: string;
    type: NotificationType;
    title: string;
    description: string | null;
    created_at: string; // ISO datetime
    // false = belum dibaca (ditandai titik & dihitung di badge lonceng)
    read: boolean;
    // Halaman tujuan saat notifikasi diklik, contoh "/driver-logs"
    url: string | null;
};

export type NotificationFeed = {
    // Semua notifikasi belum dibaca (bisa lebih banyak dari yang ada di items)
    unread_count: number;
    // Notifikasi terbaru (maksimal 20)
    items: AppNotification[];
};
