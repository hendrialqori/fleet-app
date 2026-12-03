import { format, isSameDay } from 'date-fns';
import { Eye } from 'lucide-react';
import { memo } from 'react';

import { ListCell, ListRow, ListTable } from '@/components/list-table';
import { RelativeDate } from '@/components/relative-date';
import { StatusBadge } from '@/components/status-badge';
import { TableRowActions } from '@/components/table-row-actions';
import { usePermission } from '@/hooks/use-permission';
import { formatDateTime } from '@/lib/format';
import type { DriverLog } from '@/types/driver-log';
import type { DriverLogPhotoField } from '../schema/driver-log';
import { LogPhotoStrip } from './log-photo-strip';

const COLUMNS = [
    { label: 'Tanggal buat' },
    { label: 'Pengemudi' },
    { label: 'Kendaraan' },
    { label: 'Status' },
    // Isi kolom: pasangan odometer (awal, akhir) | pasangan BBM (dari 0, nota)
    { label: 'Foto odometer | BBM' },
    { label: 'Aksi', className: 'text-right' },
];

// Waktu nota BBM diunggah: jam saja jika di hari yang sama dengan log, selain itu tanggal & jam
const receiptTime = (log: DriverLog) => {
    if (!log.fuel_receipt_uploaded_at) return null;

    const uploadedAt = new Date(log.fuel_receipt_uploaded_at);

    return isSameDay(uploadedAt, new Date(log.created_at)) ? format(uploadedAt, 'HH.mm') : formatDateTime(uploadedAt);
};

type LogTableProps = {
    logs: DriverLog[];
    onDetail: (log: DriverLog) => void;
    onEdit: (log: DriverLog) => void;
    onDelete: (log: DriverLog) => void;
    onPreviewPhoto: (preview: { log: DriverLog; key: DriverLogPhotoField }) => void;
};

/**
 * Di-memo: tabel hanya render ulang jika `logs` atau callback berubah, tidak saat dialog di halaman dibuka/ditutup.
 * Callback harus stabil (mis. `dialog.open` dari useDialogState).
 */
export const LogTable = memo(function LogTable({ logs, onDetail, onEdit, onDelete, onPreviewPhoto }: LogTableProps) {
    // Aksi tanpa permission tidak ditampilkan (guard mengembalikan undefined)
    const { guard } = usePermission();

    return (
        <ListTable columns={COLUMNS} minWidth={900}>
            {logs.map((log) => {
                // Kendaraan yang sudah dihapus tidak punya no polisi
                const plate = log.plate_number ?? '-';
                const notaTime = receiptTime(log);

                return (
                    <ListRow key={log.id}>
                        <ListCell>
                            <RelativeDate value={log.created_at} />
                        </ListCell>
                        <ListCell>{log.driver_name ?? <span className="text-muted-foreground">-</span>}</ListCell>
                        <ListCell className="whitespace-nowrap">{log.plate_number ?? <span className="text-muted-foreground">-</span>}</ListCell>
                        <ListCell>
                            {/* Status dari server: mengisi jika ada foto nota BBM; di bawahnya waktu nota diunggah */}
                            <div className="flex flex-col items-start gap-1">
                                {log.refueled ? (
                                    <StatusBadge tone="success">Mengisi</StatusBadge>
                                ) : (
                                    <StatusBadge tone="neutral">Tidak mengisi</StatusBadge>
                                )}
                                {notaTime && <span className="text-muted-foreground text-xs whitespace-nowrap">Nota {notaTime}</span>}
                            </div>
                        </ListCell>
                        <ListCell>
                            <LogPhotoStrip log={log} onPreview={onPreviewPhoto} />
                        </ListCell>
                        <ListCell>
                            {/* Ubah hanya untuk mengganti foto */}
                            <TableRowActions
                                label={`log ${plate} ${formatDateTime(log.created_at)}`}
                                onEdit={guard('driver-logs:update', () => onEdit(log))}
                                actions={[{ label: 'Lihat detail', icon: <Eye />, onSelect: () => onDetail(log) }]}
                                onDelete={guard('driver-logs:delete', () => onDelete(log))}
                            />
                        </ListCell>
                    </ListRow>
                );
            })}
        </ListTable>
    );
});
