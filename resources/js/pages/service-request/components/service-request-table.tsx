import { Check, Eye, FileDown, X } from 'lucide-react';
import { memo } from 'react';

import { ListCell, ListRow, ListTable } from '@/components/list-table';
import { RelativeDate } from '@/components/relative-date';
import { StatusBadge } from '@/components/status-badge';
import { TableRowActions } from '@/components/table-row-actions';
import { Badge } from '@/components/ui/badge';
import { usePermission } from '@/hooks/use-permission';
import { formatDate } from '@/lib/format';
import type { ServiceRequest } from '@/types/service-request';
import { STATUS_BADGES } from '../lib/filters';

const COLUMNS = [
    { label: 'Tanggal service' },
    { label: 'Kendaraan' },
    { label: 'Pengemudi' },
    { label: 'Bengkel' },
    { label: 'Jenis service' },
    { label: 'Status' },
    { label: 'Diajukan' },
    { label: 'Aksi', className: 'text-right' },
];

// Server membalas Content-Disposition: attachment, jadi browser mengunduh tanpa berpindah halaman
const downloadPdf = (request: ServiceRequest) => {
    window.location.href = route('service-requests.pdf', request.id);
};

type ServiceRequestTableProps = {
    requests: ServiceRequest[];
    onDetail: (request: ServiceRequest) => void;
    onApprove: (request: ServiceRequest) => void;
    onReject: (request: ServiceRequest) => void;
    onDelete: (request: ServiceRequest) => void;
};

// Di-memo: tidak render ulang saat input pencarian diketik atau dialog di halaman dibuka/ditutup;
// callback dari halaman harus stabil (mis. `dialog.open` dari useDialogState atau useCallback).
export const ServiceRequestTable = memo(function ServiceRequestTable({
    requests,
    onDetail,
    onApprove,
    onReject,
    onDelete,
}: ServiceRequestTableProps) {
    // Aksi tanpa permission tidak ditampilkan (guard mengembalikan undefined)
    const { guard } = usePermission();

    return (
        <ListTable columns={COLUMNS} minWidth={1100}>
            {requests.map((request) => {
                const status = STATUS_BADGES[request.status];

                return (
                    <ListRow key={request.id}>
                        <ListCell className="whitespace-nowrap">{formatDate(request.service_date)}</ListCell>
                        <ListCell>
                            <p className="whitespace-nowrap">{request.plate_number}</p>
                            {request.brand_model && <p className="text-muted-foreground truncate">{request.brand_model}</p>}
                        </ListCell>
                        <ListCell>{request.driver_name ?? <span className="text-muted-foreground">-</span>}</ListCell>
                        <ListCell>{request.workshop_name ?? <span className="text-muted-foreground">-</span>}</ListCell>
                        <ListCell>
                            {request.service_types.length > 0 ? (
                                <div className="flex max-w-64 flex-wrap gap-1">
                                    {request.service_types.map((type) => (
                                        <Badge key={type} variant="secondary" className="font-normal">
                                            {type}
                                        </Badge>
                                    ))}
                                </div>
                            ) : (
                                <span className="text-muted-foreground">-</span>
                            )}
                        </ListCell>
                        <ListCell>
                            <StatusBadge tone={status.tone}>{status.label}</StatusBadge>
                        </ListCell>
                        <ListCell>
                            <RelativeDate value={request.created_at} />
                        </ListCell>
                        <ListCell>
                            <TableRowActions
                                label={`pengajuan ${request.plate_number} ${formatDate(request.service_date)}`}
                                actions={[
                                    { label: 'Lihat detail', icon: <Eye />, onSelect: () => onDetail(request) },
                                    // Approve & tolak hanya untuk pengajuan yang belum diputuskan (izin yang sama)
                                    ...(request.status === 'pending'
                                        ? [
                                              {
                                                  label: 'Approve',
                                                  icon: <Check />,
                                                  onSelect: guard('service-requests:approve', () => onApprove(request)),
                                              },
                                              {
                                                  label: 'Tolak',
                                                  icon: <X />,
                                                  onSelect: guard('service-requests:approve', () => onReject(request)),
                                              },
                                          ]
                                        : []),
                                    // PDF formulir hanya untuk pengajuan yang sudah selesai
                                    ...(request.status === 'completed'
                                        ? [{ label: 'Unduh PDF', icon: <FileDown />, onSelect: () => downloadPdf(request) }]
                                        : []),
                                ]}
                                onDelete={guard('service-requests:delete', () => onDelete(request))}
                            />
                        </ListCell>
                    </ListRow>
                );
            })}
        </ListTable>
    );
});
