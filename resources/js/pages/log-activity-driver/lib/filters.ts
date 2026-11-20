import { format, isValid, parseISO } from 'date-fns';

import type { ActivityLog } from '@/types/activity-log';

export type RefuelTab = 'all' | 'refueled' | 'not-refueled';

export const REFUEL_TABS: { value: RefuelTab; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'refueled', label: 'Mengisi' },
    { value: 'not-refueled', label: 'Tidak mengisi' },
];

export type LogFilters = {
    tab: RefuelTab;
    // Tanggal yyyy-MM-dd; null = tanpa batas
    from: string | null;
    to: string | null;
    // No polisi yang dipilih; kosong = semua kendaraan
    plates: string[];
};

export const DEFAULT_FILTERS: LogFilters = { tab: 'all', from: null, to: null, plates: [] };

const DATE_KEY = 'yyyy-MM-dd';

export const toDateKey = (date: Date) => format(date, DATE_KEY);

export function matchesTab(log: ActivityLog, tab: RefuelTab): boolean {
    if (tab === 'refueled') return log.refueled;
    if (tab === 'not-refueled') return !log.refueled;

    return true;
}

/** Cocokkan tanggal log (zona waktu lokal) dengan rentang tanggal; `to` kosong berarti satu hari `from` */
export function matchesDateRange(log: ActivityLog, from: string | null, to: string | null): boolean {
    if (!from) return true;

    const day = toDateKey(new Date(log.recorded_at));

    return day >= from && day <= (to ?? from);
}

/**
 * Terapkan filter tanggal & kendaraan, lalu hitung jumlah per tab dari hasil itu
 * (badge tab mengikuti filter yang sedang aktif), dan terakhir filter tab.
 * Hasil diurutkan dari yang terbaru.
 */
export function filterLogs(logs: ActivityLog[], filters: LogFilters) {
    const matched = logs
        .filter((log) => matchesDateRange(log, filters.from, filters.to))
        .filter((log) => filters.plates.length === 0 || filters.plates.includes(log.plate_number))
        .sort((a, b) => b.recorded_at.localeCompare(a.recorded_at));

    const counts: Record<RefuelTab, number> = {
        all: matched.length,
        refueled: matched.filter((log) => log.refueled).length,
        'not-refueled': matched.filter((log) => !log.refueled).length,
    };

    return { rows: matched.filter((log) => matchesTab(log, filters.tab)), counts };
}

// Tanggal dari URL hanya diterima jika berformat yyyy-MM-dd yang valid
const parseDateParam = (value: string | null) => (value && /^\d{4}-\d{2}-\d{2}$/.test(value) && isValid(parseISO(value)) ? value : null);

/** Baca filter dari query string URL; nilai tidak dikenal dikembalikan ke default */
export function parseFilters(search: string): LogFilters {
    const params = new URLSearchParams(search);
    const tab = params.get('tab');
    const from = parseDateParam(params.get('from'));

    return {
        tab: REFUEL_TABS.some((item) => item.value === tab) ? (tab as RefuelTab) : DEFAULT_FILTERS.tab,
        from,
        to: from ? parseDateParam(params.get('to')) : null,
        plates: params.getAll('plate').filter(Boolean),
    };
}

/** Query string untuk filter; nilai default tidak ditulis agar URL tetap pendek */
export function filtersToSearch(filters: LogFilters): string {
    const params = new URLSearchParams();

    if (filters.tab !== DEFAULT_FILTERS.tab) params.set('tab', filters.tab);
    if (filters.from) params.set('from', filters.from);
    if (filters.from && filters.to) params.set('to', filters.to);
    filters.plates.forEach((plate) => params.append('plate', plate));

    const search = params.toString();

    return search ? `?${search}` : '';
}
