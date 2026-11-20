import { EllipsisVertical, Trash } from 'lucide-react';

import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { formatDateTime, formatRelative } from '@/lib/format';
import type { ActivityLog } from '@/types/activity-log';
import { PhotoThumbnail } from './photo-thumbnail';

// Kolom foto bukti beserta key-nya di ActivityLog['photos']
const PHOTO_COLUMNS: { key: keyof ActivityLog['photos']; label: string }[] = [
    { key: 'fuel_from_zero', label: 'Foto BBM (dari 0)' },
    { key: 'odometer_start', label: 'Odometer awal' },
    { key: 'odometer_end', label: 'Odometer akhir' },
    { key: 'fuel_receipt', label: 'Nota BBM' },
];

const COLUMNS = [
    { label: 'Tanggal' },
    { label: 'Kendaraan' },
    { label: 'Status' },
    ...PHOTO_COLUMNS.map((column) => ({ label: column.label })),
    { label: 'Aksi', className: 'text-right' },
];

const cellClass = 'px-5 py-3.5 align-middle';

type LogTableProps = {
    logs: ActivityLog[];
    onDelete: (log: ActivityLog) => void;
};

// Tabel bisa digulir horizontal di dalam kartu pada layar sempit
export function LogTable({ logs, onDelete }: LogTableProps) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full min-w-[960px] border-collapse text-left">
                <thead className="bg-[#FAFAFB]">
                    <tr>
                        {COLUMNS.map((column) => (
                            <th
                                key={column.label}
                                scope="col"
                                className={`text-muted-foreground px-5 py-3 text-xs font-semibold tracking-wide whitespace-nowrap uppercase ${column.className ?? ''}`}
                            >
                                {column.label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {logs.map((log) => (
                        <tr key={log.id} className="border-t border-[#F0F0F2] text-sm transition-colors duration-150 hover:bg-[#FAFAFB]">
                            <td className={`${cellClass} whitespace-nowrap`}>
                                <p>{formatRelative(log.recorded_at)}</p>
                                <p className="text-muted-foreground text-xs">{formatDateTime(log.recorded_at)}</p>
                            </td>
                            <td className={`${cellClass} whitespace-nowrap`}>{log.plate_number}</td>
                            <td className={cellClass}>
                                {log.refueled ? (
                                    <StatusBadge tone="success">Mengisi</StatusBadge>
                                ) : (
                                    <StatusBadge tone="neutral">Tidak mengisi</StatusBadge>
                                )}
                            </td>
                            {PHOTO_COLUMNS.map((column) => (
                                <td key={column.key} className={cellClass}>
                                    <PhotoThumbnail src={log.photos[column.key]} title={`${column.label} - ${log.plate_number}`} />
                                </td>
                            ))}
                            <td className={`${cellClass} text-right`}>
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            aria-label={`Aksi untuk log ${log.plate_number} ${formatDateTime(log.recorded_at)}`}
                                        >
                                            <EllipsisVertical />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end" className="min-w-40">
                                        <DropdownMenuItem variant="destructive" onSelect={() => onDelete(log)}>
                                            <Trash />
                                            Hapus
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
