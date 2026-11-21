import type { AppNotification } from '@/types/notification';

/**
 * Data contoh untuk melihat tampilan NotificationMenu selama backend notifikasi belum ada.
 * Hapus file ini setelah notifikasi diambil dari server.
 */
const minutesAgo = (minutes: number) => new Date(Date.now() - minutes * 60_000).toISOString();

export const SAMPLE_NOTIFICATIONS: AppNotification[] = [
    {
        id: 1,
        type: 'driver_log_incomplete',
        title: 'Log ANGGA belum lengkap',
        description: 'KB 8082 CG belum mengunggah foto odometer akhir.',
        created_at: minutesAgo(12),
        read: false,
    },
    {
        id: 2,
        type: 'driver_pending',
        title: 'Pengemudi baru menunggu aktivasi',
        description: 'BUDI SANTOSO mendaftar dari aplikasi pengemudi.',
        created_at: minutesAgo(95),
        read: false,
    },
    {
        id: 3,
        type: 'finding_report',
        title: 'Laporan temuan baru diunggah',
        description: 'form-temuan-monitoring-cartrack-2026-11-20.pdf',
        created_at: minutesAgo(60 * 20),
        read: true,
    },
    {
        id: 4,
        type: 'info',
        title: 'Akses Anda diperbarui',
        description: 'Role admin-fleet sekarang dapat mengelola lokasi.',
        created_at: minutesAgo(60 * 50),
        read: true,
    },
];
