import { Check, FileDown, X } from 'lucide-react';

import { Guard } from '@/components/guard';
import { StatusBadge } from '@/components/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { formatDate, formatDateTime } from '@/lib/format';
import type { ServiceRequest } from '@/types/service-request';
import { STATUS_BADGES } from '../lib/filters';
import { ServiceRequestPhotos } from './service-request-photos';

type ServiceRequestDetailDialogProps = {
    request: ServiceRequest;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onApprove: (request: ServiceRequest) => void;
    onReject: (request: ServiceRequest) => void;
};

// Keterangan status di bawah badge, contoh "Disetujui oleh HENDRA · 24/11/2026 09:12"
function statusNote(request: ServiceRequest): string {
    if (request.status === 'pending') return 'Menunggu persetujuan supervisor';
    if (request.status === 'rejected') {
        return `Ditolak oleh ${request.rejector_name ?? '-'} · ${request.rejected_at ? formatDateTime(request.rejected_at) : '-'}`;
    }

    const approval = `Disetujui oleh ${request.approver_name ?? '-'} · ${request.approved_at ? formatDateTime(request.approved_at) : '-'}`;

    return request.completed_at ? `${approval}. Selesai ${formatDateTime(request.completed_at)}` : approval;
}

/**
 * Detail satu pengajuan service (hanya baca), dengan tombol Tolak & Approve selama belum diputuskan.
 */
export function ServiceRequestDetailDialog({ request, open, onOpenChange, onApprove, onReject }: ServiceRequestDetailDialogProps) {
    const status = STATUS_BADGES[request.status];
    const rows = [
        { label: 'Diajukan oleh', value: `${request.driver_name ?? 'Pengemudi dihapus'} · ${formatDateTime(request.created_at)}` },
        { label: 'Kendaraan', value: request.brand_model ? `${request.plate_number} · ${request.brand_model}` : request.plate_number },
        { label: 'Tanggal', value: formatDate(request.service_date) },
        { label: 'Jam pergi', value: request.departed_at ? formatDateTime(request.departed_at) : null },
        { label: 'Jam pulang', value: request.returned_at ? formatDateTime(request.returned_at) : null },
        { label: 'Tujuan bengkel', value: request.workshop_name },
    ];

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Detail Pengajuan Service</DialogTitle>
                    <DialogDescription>
                        {request.plate_number} · {formatDate(request.service_date)}
                    </DialogDescription>
                </DialogHeader>

                <div className="bg-muted/50 flex flex-col gap-1.5 rounded-md border p-4 text-sm">
                    <StatusBadge tone={status.tone} className="self-start">
                        {status.label}
                    </StatusBadge>
                    <p className="text-muted-foreground">{statusNote(request)}</p>
                    {request.rejection_reason && (
                        <p className="whitespace-pre-line">
                            <span className="text-muted-foreground">Alasan: </span>
                            {request.rejection_reason}
                        </p>
                    )}
                </div>

                <dl className="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                    {rows.map((row) => (
                        <div key={row.label} className="contents">
                            <dt className="text-muted-foreground">{row.label}</dt>
                            <dd className="text-right font-medium">
                                {row.value ?? <span className="text-muted-foreground font-normal">Belum diisi</span>}
                            </dd>
                        </div>
                    ))}
                </dl>

                <section className="flex flex-col gap-1.5 border-t pt-4 text-sm">
                    <h3 className="text-muted-foreground">Keluhan</h3>
                    <p className="whitespace-pre-line">{request.complaint}</p>
                </section>

                <section className="flex flex-col gap-1.5 text-sm">
                    <h3 className="text-muted-foreground">Jenis service</h3>
                    {request.service_types.length > 0 ? (
                        <div className="flex flex-wrap gap-1.5">
                            {request.service_types.map((type) => (
                                <Badge key={type} variant="secondary" className="font-normal">
                                    {type}
                                </Badge>
                            ))}
                        </div>
                    ) : (
                        <p className="text-muted-foreground">Tidak dipilih</p>
                    )}
                </section>

                <ServiceRequestPhotos
                    requestId={request.id}
                    title="Foto dokumentasi"
                    photos={request.photos.documentation}
                    emptyText="Tidak ada foto"
                />

                {(request.status === 'approved' || request.status === 'completed') && (
                    <ServiceRequestPhotos requestId={request.id} title="Bukti service" photos={request.photos.proof} emptyText="Belum diupload" />
                )}

                {request.status === 'pending' && (
                    <Guard allow="service-requests:approve">
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => onReject(request)}>
                                <X />
                                Tolak
                            </Button>
                            <Button type="button" onClick={() => onApprove(request)}>
                                <Check />
                                Approve pengajuan
                            </Button>
                        </DialogFooter>
                    </Guard>
                )}

                {request.status === 'completed' && (
                    <DialogFooter>
                        {/* Unduhan biasa (Content-Disposition: attachment), halaman tidak berpindah */}
                        <Button asChild variant="outline">
                            <a href={route('service-requests.pdf', request.id)} download>
                                <FileDown />
                                Unduh PDF
                            </a>
                        </Button>
                    </DialogFooter>
                )}
            </DialogContent>
        </Dialog>
    );
}
