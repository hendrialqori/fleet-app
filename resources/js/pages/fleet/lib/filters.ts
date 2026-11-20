import type { Vehicle } from '@/types/vehicle';

export type VehicleFilters = {
    q: string;
};

export const DEFAULT_FILTERS: VehicleFilters = { q: '' };

// Spasi diabaikan agar "kb8082" tetap cocok dengan "KB 8082 CG"
const compact = (value: string) => value.replace(/\s+/g, '').toLowerCase();

/** Cocokkan nomor polisi atau merek & model dengan kata kunci (tanpa membedakan huruf besar/kecil dan spasi) */
export function matchesQuery(vehicle: Vehicle, q: string): boolean {
    const keyword = compact(q);

    if (!keyword) return true;

    return compact(vehicle.plate_number).includes(keyword) || compact(vehicle.brand_model).includes(keyword);
}

export const filterVehicles = (vehicles: Vehicle[], filters: VehicleFilters) => vehicles.filter((vehicle) => matchesQuery(vehicle, filters.q));

/** Baca filter dari query string URL */
export function parseFilters(search: string): VehicleFilters {
    return { q: new URLSearchParams(search).get('q') ?? DEFAULT_FILTERS.q };
}

/** Query string untuk filter; kosong jika tanpa pencarian */
export function filtersToSearch(filters: VehicleFilters): string {
    const q = filters.q.trim();

    return q ? `?${new URLSearchParams({ q }).toString()}` : '';
}
