import { ListCell, ListRow, ListTable } from '@/components/list-table';
import { RelativeDate } from '@/components/relative-date';
import { StatusBadge } from '@/components/status-badge';
import { TableRowActions } from '@/components/table-row-actions';
import { formatDateTime } from '@/lib/format';
import type { ActivityLog } from '@/types/activity-log';
import { LOG_PHOTOS } from '../schema/activity-log';
import { PhotoThumbnail } from './photo-thumbnail';

// Kolom foto bukti beserta key-nya di ActivityLog['photos']
const PHOTO_COLUMNS = LOG_PHOTOS;

const COLUMNS = [
    { label: 'Tanggal' },
    { label: 'Pengemudi' },
    { label: 'Kendaraan' },
    { label: 'Status' },
    ...PHOTO_COLUMNS.map((column) => ({ label: column.label })),
    { label: 'Aksi', className: 'text-right' },
];

type LogTableProps = {
    logs: ActivityLog[];
    onEdit: (log: ActivityLog) => void;
    onDelete: (log: ActivityLog) => void;
};

export function LogTable({ logs, onEdit, onDelete }: LogTableProps) {
    return (
        <ListTable columns={COLUMNS} minWidth={1080}>
            {logs.map((log) => {
                // Kendaraan yang sudah dihapus tidak punya no polisi
                const plate = log.plate_number ?? '-';

                return (
                    <ListRow key={log.id}>
                        <ListCell>
                            <RelativeDate value={log.recorded_at} />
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
                                <PhotoThumbnail src={log.photos[column.key]} title={`${column.label} - ${plate}`} />
                            </ListCell>
                        ))}
                        <ListCell>
                            {/* Ubah hanya untuk mengganti foto */}
                            <TableRowActions
                                label={`log ${plate} ${formatDateTime(log.recorded_at)}`}
                                onEdit={() => onEdit(log)}
                                onDelete={() => onDelete(log)}
                            />
                        </ListCell>
                    </ListRow>
                );
            })}
        </ListTable>
    );
}
