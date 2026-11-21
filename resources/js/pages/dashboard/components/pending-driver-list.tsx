import { Link } from '@inertiajs/react';
import { UserCheck } from 'lucide-react';

import { Guard } from '@/components/guard';
import { Button } from '@/components/ui/button';
import { formatRelative, getInitials } from '@/lib/format';
import type { DashboardList, PendingDriver } from '@/types/dashboard';
import { DashboardPanel, PanelEmpty } from './dashboard-panel';

// Pengemudi yang mendaftar tetapi belum diaktifkan; aktivasi dilakukan di halaman driver
export function PendingDriverList({ drivers }: { drivers: DashboardList<PendingDriver> }) {
    return (
        <DashboardPanel
            title="Menunggu aktivasi"
            icon={UserCheck}
            tone="violet"
            description="Pengemudi yang belum aktif"
            action={
                // Tautan ke halaman driver hanya untuk yang boleh membukanya
                drivers.total > 0 && (
                    <Guard allow="drivers:read">
                        <Button variant="outline" size="sm" asChild>
                            <Link href={route('drivers.index', { tab: 'inactive' })}>Lihat semua</Link>
                        </Button>
                    </Guard>
                )
            }
            footer={drivers.total > 0 ? `Menampilkan ${drivers.data.length} dari ${drivers.total} pengemudi` : undefined}
        >
            {drivers.data.length === 0 ? (
                <PanelEmpty>Tidak ada pengemudi yang menunggu aktivasi.</PanelEmpty>
            ) : (
                <ul className="divide-y divide-[#F0F0F2]">
                    {drivers.data.map((driver) => (
                        <li key={driver.id} className="flex items-center gap-3 px-5 py-3">
                            <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-violet-50 text-xs font-medium text-violet-600">
                                {getInitials(driver.fullname)}
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium">{driver.fullname}</p>
                                <p className="text-muted-foreground text-xs">@{driver.username}</p>
                            </div>
                            <p className="text-muted-foreground shrink-0 text-xs">Daftar {formatRelative(driver.created_at).toLowerCase()}</p>
                        </li>
                    ))}
                </ul>
            )}
        </DashboardPanel>
    );
}
