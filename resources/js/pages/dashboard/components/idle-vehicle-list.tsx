import { parseISO } from 'date-fns';
import { CircleParking, MapPin, Truck } from 'lucide-react';

import { formatRelative } from '@/lib/format';
import type { DashboardList, IdleVehicle } from '@/types/dashboard';
import { DashboardPanel, IconChip, PanelEmpty } from './dashboard-panel';

// Kolom: kendaraan (fleksibel), lokasi, terakhir dipakai; dipakai bersama oleh judul kolom dan setiap baris
const ROW_GRID = 'grid grid-cols-[minmax(0,1fr)_minmax(0,8rem)_minmax(0,7.5rem)] items-start gap-3 px-5';

// Kendaraan yang hari ini belum dipakai (belum ada log dengan foto odometer awal), beserta lokasi dan kapan terakhir dipakai
export function IdleVehicleList({ vehicles }: { vehicles: DashboardList<IdleVehicle> }) {
    return (
        <DashboardPanel
            title="Kendaraan idle"
            icon={CircleParking}
            tone="rose"
            description="Kendaraan yang tidak jalan hari ini"
            footer={vehicles.total > 0 ? `Menampilkan ${vehicles.data.length} dari ${vehicles.total} kendaraan` : undefined}
        >
            {vehicles.data.length === 0 ? (
                <PanelEmpty>Semua kendaraan sudah dipakai hari ini.</PanelEmpty>
            ) : (
                <>
                    <div className={`${ROW_GRID} text-muted-foreground border-b border-[#F0F0F2] bg-[#FAFAFB] py-2 text-xs font-medium`}>
                        <span>Kendaraan</span>
                        <span>Lokasi</span>
                        <span className="text-right">Terakhir dipakai</span>
                    </div>
                    <ul className="divide-y divide-[#F0F0F2]">
                        {vehicles.data.map((vehicle) => (
                            <li key={vehicle.id} className={`${ROW_GRID} py-3`}>
                                <div className="flex min-w-0 items-start gap-3">
                                    <IconChip icon={Truck} tone="rose" size="sm" />
                                    <div className="min-w-0">
                                        <p className="truncate text-sm leading-5 font-medium">{vehicle.plate_number}</p>
                                        {vehicle.brand_model && <p className="text-muted-foreground truncate text-xs">{vehicle.brand_model}</p>}
                                    </div>
                                </div>
                                {/* Sejajar dengan baris plat (leading-5 sama dengan teks plat) */}
                                <p className="flex min-w-0 items-center gap-1 text-sm leading-5">
                                    <MapPin className="text-muted-foreground size-3.5 shrink-0" aria-hidden />
                                    <span className={vehicle.location ? 'truncate' : 'text-muted-foreground truncate'}>
                                        {vehicle.location ?? 'Belum diatur'}
                                    </span>
                                </p>
                                <p className="text-muted-foreground text-right text-xs leading-5">
                                    {vehicle.last_used ? formatRelative(parseISO(vehicle.last_used)) : 'Belum pernah dipakai'}
                                </p>
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </DashboardPanel>
    );
}
