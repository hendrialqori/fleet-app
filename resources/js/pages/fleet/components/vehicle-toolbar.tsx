import { SearchInput } from '@/components/search-input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectSeparator, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { LocationOption } from '@/types/location';
import { ALL_LOCATIONS, NO_LOCATION } from '../lib/filters';

type VehicleToolbarProps = {
    query: string;
    location: string;
    locations: LocationOption[];
    onQueryChange: (query: string) => void;
    onLocationChange: (location: string) => void;
};

// Kendaraan tidak punya status, jadi toolbar hanya berisi pencarian dan filter lokasi
export function VehicleToolbar({ query, location, locations, onQueryChange, onLocationChange }: VehicleToolbarProps) {
    return (
        <div className="flex flex-wrap items-center justify-end gap-2 border-b border-[#ECECEF] px-5 py-3">
            <SearchInput
                id="vehicle-search"
                label="Cari kendaraan"
                placeholder="Cari nomor polisi atau merek…"
                value={query}
                onChange={onQueryChange}
            />
            <Label htmlFor="vehicle-location-filter" className="text-muted-foreground font-normal">
                Lokasi
            </Label>
            <Select value={location} onValueChange={onLocationChange}>
                <SelectTrigger id="vehicle-location-filter" className="min-w-40 bg-white">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value={ALL_LOCATIONS}>Semua lokasi</SelectItem>
                    <SelectItem value={NO_LOCATION}>Tanpa lokasi</SelectItem>
                    {locations.length > 0 && <SelectSeparator />}
                    {locations.map((item) => (
                        <SelectItem key={item.id} value={String(item.id)}>
                            {item.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
