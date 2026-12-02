import { Eye } from 'lucide-react';
import { memo } from 'react';

import { ListCell, ListRow, ListTable } from '@/components/list-table';
import { RelativeDate } from '@/components/relative-date';
import { StatusBadge } from '@/components/status-badge';
import { TableRowActions } from '@/components/table-row-actions';
import { usePermission } from '@/hooks/use-permission';
import { formatDateTime } from '@/lib/format';
import type { DriverLog } from '@/types/driver-log';
import { LOG_PHOTOS } from '../schema/driver-log';
import { PhotoThumbnail } from './photo-thumbnail';

// Kolom foto bukti beserta key-nya di DriverLog['photos']
const PHOTO_COLUMNS = LOG_PHOTOS;

const COLUMNS = [
    { label: 'Tanggal buat' },
    { label: 'Pengemudi' },
    { label: 'Kendaraan' },
    { label: 'Status' },
    ...PHOTO_COLUMNS.map((column) => ({ label: column.label })),
    { label: 'Upload nota' },
    { label: 'Aksi', className: 'text-right' },
];

type LogTableProps = {
    logs: DriverLog[];
    onDetail: (log: DriverLog) => void;
    onEdit: (log: DriverLog) => void;
    onDelete: (log: DriverLog) => void;
    onPreviewPhoto: (photo: { src: string; title: string }) => void;
};

/**
 * Di-memo: tabel hanya render ulang jika `logs` atau callback berubah, tidak saat dialog di halaman dibuka/ditutup.
 * Callback harus stabil (mis. `dialog.open` dari useDialogState).
 */
export const LogTable = memo(function LogTable({ logs, onDetail, onEdit, onDelete, onPreviewPhoto }: LogTableProps) {
    // Aksi tanpa permission tidak ditampilkan (guard mengembalikan undefined)
    const { guard } = usePermission();

    return (
        <ListTable columns={COLUMNS} minWidth={1200}>
            {logs.map((log) => {
                // Kendaraan yang sudah dihapus tidak punya no polisi
                const plate = log.plate_number ?? '-';

                return (
                    <ListRow key={log.id}>
                        <ListCell>
                            <RelativeDate value={log.created_at} />
                        </ListCell>
                        <ListCell>{log.driver_name ?? <span className="text-muted-foreground">-</span>}</ListCell>
                        <ListCell className="whitespace-nowrap">{log.plate_number ?? <span className="text-muted-foreground">-</span>}</ListCell>
                        <ListCell>
                            {/* Status dari server: mengisi jika ada foto nota BBM */}
                            {log.refueled ? (
                                <StatusBadge tone="success">Mengisi</StatusBadge>
                            ) : (
                                <StatusBadge tone="neutral">Tidak mengisi</StatusBadge>
                            )}
                        </ListCell>
                        {PHOTO_COLUMNS.map((column) => (
                            <ListCell key={column.key}>
                                <PhotoThumbnail
                                    src={log.photos[column.key]}
                                    thumbnailSrc={log.thumbnails[column.key]}
                                    title={`${column.label} - ${plate}`}
                                    onPreview={onPreviewPhoto}
                                />
                            </ListCell>
                        ))}
                        <ListCell>
                            {/* Waktu foto nota BBM terakhir diunggah; "-" jika belum ada nota */}
                            <RelativeDate value={log.fuel_receipt_uploaded_at} />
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
