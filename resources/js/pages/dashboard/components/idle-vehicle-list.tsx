import { parseISO } from 'date-fns';
import { CircleParking, Truck } from 'lucide-react';

import { formatRelative } from '@/lib/format';
import type { DashboardList, IdleVehicle } from '@/types/dashboard';
import { DashboardPanel, IconChip, PanelEmpty } from './dashboard-panel';

// Kendaraan yang hari ini belum dipakai (belum ada log dengan foto odometer awal), beserta kapan terakhir dipakai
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
                <ul className="divide-y divide-[#F0F0F2]">
                    {vehicles.data.map((vehicle) => (
                        <li key={vehicle.id} className="flex items-center justify-between gap-3 px-5 py-3">
                            <div className="flex min-w-0 items-center gap-3">
                                <IconChip icon={Truck} tone="rose" size="sm" />
                                <div className="min-w-0">
                                    <p className="text-sm font-medium">{vehicle.plate_number}</p>
                                    {vehicle.brand_model && <p className="text-muted-foreground truncate text-xs">{vehicle.brand_model}</p>}
                                </div>
                            </div>
                            <p className="text-muted-foreground shrink-0 text-right text-xs">
                                {vehicle.last_used ? `Terakhir ${formatRelative(parseISO(vehicle.last_used)).toLowerCase()}` : 'Belum pernah dipakai'}
                            </p>
                        </li>
                    ))}
                </ul>
            )}
        </DashboardPanel>
    );
}
