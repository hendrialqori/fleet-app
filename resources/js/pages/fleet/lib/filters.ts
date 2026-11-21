import type { Vehicle } from '@/types/vehicle';

// Nilai filter lokasi: semua lokasi, kendaraan tanpa lokasi, atau id lokasi (string)
export const ALL_LOCATIONS = 'all';
export const NO_LOCATION = 'none';

export type VehicleFilters = {
    q: string;
    location: string;
};

export const DEFAULT_FILTERS: VehicleFilters = { q: '', location: ALL_LOCATIONS };

// Spasi diabaikan agar "kb8082" tetap cocok dengan "KB 8082 CG"
const compact = (value: string) => value.replace(/\s+/g, '').toLowerCase();

/** Cocokkan nomor polisi atau merek & model dengan kata kunci (tanpa membedakan huruf besar/kecil dan spasi) */
export function matchesQuery(vehicle: Vehicle, q: string): boolean {
    const keyword = compact(q);

    if (!keyword) return true;

    return compact(vehicle.plate_number).includes(keyword) || compact(vehicle.brand_model).includes(keyword);
}

export function matchesLocation(vehicle: Vehicle, location: string): boolean {
    if (location === ALL_LOCATIONS) return true;
    if (location === NO_LOCATION) return vehicle.location_id === null;

    return String(vehicle.location_id) === location;
}

export const filterVehicles = (vehicles: Vehicle[], filters: VehicleFilters) =>
    vehicles.filter((vehicle) => matchesQuery(vehicle, filters.q) && matchesLocation(vehicle, filters.location));

/**
 * Baca filter dari query string URL; lokasi yang tidak dikenal kembali ke semua lokasi.
 *
 * @param locationIds id lokasi yang ada, untuk memeriksa ?location=
 */
export function parseFilters(search: string, locationIds: number[]): VehicleFilters {
    const params = new URLSearchParams(search);
    const location = params.get('location') ?? DEFAULT_FILTERS.location;
    const isKnown = location === ALL_LOCATIONS || location === NO_LOCATION || locationIds.some((id) => String(id) === location);

    return {
        q: params.get('q') ?? DEFAULT_FILTERS.q,
        location: isKnown ? location : DEFAULT_FILTERS.location,
    };
}

/** Query string untuk filter; nilai default tidak ditulis */
export function filtersToSearch(filters: VehicleFilters): string {
    const params = new URLSearchParams();
    const q = filters.q.trim();

    if (q) params.set('q', q);
    if (filters.location !== DEFAULT_FILTERS.location) params.set('location', filters.location);

    const search = params.toString();

    return search ? `?${search}` : '';
}
