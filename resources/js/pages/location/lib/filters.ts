import type { Location } from '@/types/location';

export type LocationFilters = {
    q: string;
};

export const DEFAULT_FILTERS: LocationFilters = { q: '' };

/** Cocokkan nama atau alamat dengan kata kunci (tanpa membedakan huruf besar/kecil) */
export function matchesQuery(location: Location, q: string): boolean {
    const keyword = q.trim().toLowerCase();

    if (!keyword) return true;

    return location.name.toLowerCase().includes(keyword) || (location.address ?? '').toLowerCase().includes(keyword);
}

export const filterLocations = (locations: Location[], filters: LocationFilters) => locations.filter((location) => matchesQuery(location, filters.q));

/** Baca filter dari query string URL */
export function parseFilters(search: string): LocationFilters {
    return { q: new URLSearchParams(search).get('q') ?? DEFAULT_FILTERS.q };
}

/** Query string untuk filter; kosong jika tanpa pencarian */
export function filtersToSearch(filters: LocationFilters): string {
    const q = filters.q.trim();

    return q ? `?${new URLSearchParams({ q }).toString()}` : '';
}
