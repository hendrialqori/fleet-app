import type { User } from '@/types/rbac';

export type StatusTab = 'all' | 'active' | 'inactive';

export const STATUS_TABS: { value: StatusTab; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Belum aktif' },
];

// Nilai filter role saat tidak memfilter role apa pun
export const ALL_ROLES = 'all';

export type UserFilters = {
    tab: StatusTab;
    q: string;
    // Nama role, atau ALL_ROLES
    role: string;
};

export const DEFAULT_FILTERS: UserFilters = { tab: 'all', q: '', role: ALL_ROLES };

export const isVerified = (user: User) => user.email_verified_at !== null;

/** Cocokkan nama atau email dengan kata kunci (tanpa membedakan huruf besar/kecil) */
export function matchesQuery(user: User, q: string): boolean {
    const keyword = q.trim().toLowerCase();

    if (!keyword) return true;

    return user.name.toLowerCase().includes(keyword) || user.email.toLowerCase().includes(keyword);
}

export function matchesStatus(user: User, tab: StatusTab): boolean {
    if (tab === 'active') return isVerified(user);
    if (tab === 'inactive') return !isVerified(user);

    return true;
}

/**
 * Terapkan filter pencarian & role, lalu hitung jumlah per tab dari hasil itu
 * (badge tab mengikuti filter yang sedang aktif), dan terakhir filter tab.
 *
 * @param roleId id role yang dipilih, atau null untuk semua role
 */
export function filterUsers(users: User[], filters: UserFilters, roleId: number | null) {
    const searched = users.filter((user) => matchesQuery(user, filters.q) && (roleId === null || user.role_ids.includes(roleId)));

    const counts: Record<StatusTab, number> = {
        all: searched.length,
        active: searched.filter(isVerified).length,
        inactive: searched.filter((user) => !isVerified(user)).length,
    };

    return { rows: searched.filter((user) => matchesStatus(user, filters.tab)), counts };
}

/** Baca filter dari query string URL; nilai tidak dikenal dikembalikan ke default */
export function parseFilters(search: string): UserFilters {
    const params = new URLSearchParams(search);
    const tab = params.get('tab');

    return {
        tab: STATUS_TABS.some((item) => item.value === tab) ? (tab as StatusTab) : DEFAULT_FILTERS.tab,
        q: params.get('q') ?? DEFAULT_FILTERS.q,
        role: params.get('role') || DEFAULT_FILTERS.role,
    };
}

/** Query string untuk filter; nilai default tidak ditulis agar URL tetap pendek */
export function filtersToSearch(filters: UserFilters): string {
    const params = new URLSearchParams();

    if (filters.tab !== DEFAULT_FILTERS.tab) params.set('tab', filters.tab);
    if (filters.q.trim()) params.set('q', filters.q.trim());
    if (filters.role !== ALL_ROLES) params.set('role', filters.role);

    const search = params.toString();

    return search ? `?${search}` : '';
}
