import type { Driver } from '@/types/driver';

export type DriverTab = 'all' | 'active' | 'inactive';

export const DRIVER_TABS: { value: DriverTab; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Belum aktif' },
];

export type DriverFilters = {
    tab: DriverTab;
    q: string;
};

export const DEFAULT_FILTERS: DriverFilters = { tab: 'all', q: '' };

const isActive = (driver: Driver) => driver.verified_at !== null;

/** Cocokkan nama lengkap atau username dengan kata kunci (tanpa membedakan huruf besar/kecil) */
export function matchesQuery(driver: Driver, q: string): boolean {
    const keyword = q.trim().toLowerCase();

    if (!keyword) return true;

    return driver.fullname.toLowerCase().includes(keyword) || driver.username.toLowerCase().includes(keyword);
}

/**
 * Terapkan pencarian, lalu hitung jumlah per tab dari hasil itu (badge tab mengikuti pencarian),
 * dan terakhir filter tab.
 */
export function filterDrivers(drivers: Driver[], filters: DriverFilters) {
    const searched = drivers.filter((driver) => matchesQuery(driver, filters.q));

    const counts: Record<DriverTab, number> = {
        all: searched.length,
        active: searched.filter(isActive).length,
        inactive: searched.filter((driver) => !isActive(driver)).length,
    };

    const rows = searched.filter((driver) => {
        if (filters.tab === 'active') return isActive(driver);
        if (filters.tab === 'inactive') return !isActive(driver);

        return true;
    });

    return { rows, counts };
}

/** Baca filter dari query string URL; nilai tidak dikenal dikembalikan ke default */
export function parseFilters(search: string): DriverFilters {
    const params = new URLSearchParams(search);
    const tab = params.get('tab');

    return {
        tab: DRIVER_TABS.some((item) => item.value === tab) ? (tab as DriverTab) : DEFAULT_FILTERS.tab,
        q: params.get('q') ?? DEFAULT_FILTERS.q,
    };
}

/** Query string untuk filter; nilai default tidak ditulis agar URL tetap pendek */
export function filtersToSearch(filters: DriverFilters): string {
    const params = new URLSearchParams();

    if (filters.tab !== DEFAULT_FILTERS.tab) params.set('tab', filters.tab);
    if (filters.q.trim()) params.set('q', filters.q.trim());

    const search = params.toString();

    return search ? `?${search}` : '';
}
