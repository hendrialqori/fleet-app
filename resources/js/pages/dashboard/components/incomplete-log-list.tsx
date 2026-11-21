import { Link } from '@inertiajs/react';
import { format } from 'date-fns';
import { ChevronRight, ImageOff } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { LOG_PHOTOS } from '@/pages/driver-log/schema/driver-log';
import type { DashboardList, IncompleteLog } from '@/types/dashboard';
import { DashboardPanel, PanelEmpty } from './dashboard-panel';

const PHOTO_LABELS = Object.fromEntries(LOG_PHOTOS.map((photo) => [photo.key, photo.label]));

// Buka halaman log aktivitas pada tanggal & kendaraan log tersebut agar fotonya bisa dilengkapi
const logUrl = (log: IncompleteLog) => route('driver-logs.index', { from: log.date, ...(log.plate_number ? { plates: [log.plate_number] } : {}) });

// Daftar log hari ini yang foto wajibnya belum lengkap, beserta foto yang kurang
export function IncompleteLogList({ logs, className }: { logs: DashboardList<IncompleteLog>; className?: string }) {
    return (
        <DashboardPanel
            title="Log belum lengkap"
            icon={ImageOff}
            tone="amber"
            description="Hari ini"
            className={className}
            footer={logs.total > 0 ? `Menampilkan ${logs.data.length} dari ${logs.total} log` : undefined}
        >
            {logs.data.length === 0 ? (
                <PanelEmpty>Semua log hari ini sudah lengkap.</PanelEmpty>
            ) : (
                <ul className="divide-y divide-[#F0F0F2]">
                    {logs.data.map((log) => (
                        <li key={log.id}>
                            <Link href={logUrl(log)} className="flex items-center gap-3 px-5 py-3 hover:bg-[#F7F7F8]">
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-medium">{log.driver_name ?? 'Pengemudi dihapus'}</p>
                                    <p className="text-muted-foreground text-xs">
                                        {log.plate_number ?? 'Kendaraan dihapus'} · {format(new Date(log.created_at), 'HH.mm')}
                                    </p>
                                    <div className="mt-1.5 flex flex-wrap gap-1">
                                        {log.missing.map((field) => (
                                            <Badge key={field} variant="outline" className="border-amber-200 bg-amber-50 font-normal text-amber-700">
                                                {PHOTO_LABELS[field]}
                                            </Badge>
                                        ))}
                                    </div>
                                </div>
                                <ChevronRight className="text-muted-foreground size-4 shrink-0" aria-hidden />
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </DashboardPanel>
    );
}
