import type { StatusTone } from '@/components/status-badge';
import type { ServiceRequestStatus } from '@/types/service-request';

// Filter diproses di server (App\Http\Requests\ServiceRequest\AdminServiceRequestIndexRequest); di sini hanya bentuk query string-nya

export type StatusTab = 'all' | ServiceRequestStatus;

export const STATUS_TABS: { value: StatusTab; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'pending', label: 'Belum di-approve' },
    { value: 'approved', label: 'Disetujui' },
    { value: 'completed', label: 'Selesai' },
    { value: 'rejected', label: 'Ditolak' },
];

// Tampilan status di tabel & detail
export const STATUS_BADGES: Record<ServiceRequestStatus, { label: string; tone: StatusTone }> = {
    pending: { label: 'Belum di-approve', tone: 'warning' },
    approved: { label: 'Disetujui', tone: 'success' },
    completed: { label: 'Selesai', tone: 'neutral' },
    rejected: { label: 'Ditolak', tone: 'danger' },
};

// Filter yang sedang aktif, dikirim balik oleh server sebagai prop `filters`
export type ServiceRequestFilters = {
    tab: StatusTab;
    // Tanggal service yyyy-MM-dd; null = tanpa batas
    from: string | null;
    to: string | null;
};

export const DEFAULT_FILTERS: ServiceRequestFilters = { tab: 'all', from: null, to: null };

export const isFiltered = (filters: ServiceRequestFilters) => filters.tab !== 'all' || filters.from !== null;

/**
 * Query untuk router.get; nilai default dan halaman 1 tidak dikirim,
 * sehingga mengganti filter selalu kembali ke halaman pertama.
 *
 * @example toQuery({ tab: 'pending', from: null, to: null }, 2) // { tab: 'pending', page: 2 }
 */
export function toQuery(filters: ServiceRequestFilters, page = 1): Record<string, string | number> {
    const query: Record<string, string | number> = {};

    if (filters.tab !== 'all') query.tab = filters.tab;
    if (filters.from) query.from = filters.from;
    if (filters.from && filters.to) query.to = filters.to;
    if (page > 1) query.page = page;

    return query;
}
