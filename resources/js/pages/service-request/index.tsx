import { router } from '@inertiajs/react';
import { Wrench } from 'lucide-react';
import { useCallback, useState } from 'react';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { DateRangePicker } from '@/components/date-range-picker';
import { EmptyState } from '@/components/empty-state';
import { FilterTabs } from '@/components/filter-tabs';
import { ListPagination } from '@/components/list-pagination';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useDialogState } from '@/hooks/use-dialog-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/pagination';
import type { SubmitHelpers } from '@/types/rbac';
import type { ServiceRequest } from '@/types/service-request';
import { RejectDialog } from './components/reject-dialog';
import { ServiceRequestDetailDialog } from './components/service-request-detail-dialog';
import { ServiceRequestTable } from './components/service-request-table';
import { useServiceRequestFilters } from './hooks/use-service-request-filters';
import { STATUS_TABS, type ServiceRequestFilters, type StatusTab } from './lib/filters';
import type { RejectFormValues } from './schema/reject';

type PageProps = {
    requests: Paginated<ServiceRequest>;
    // Jumlah pengajuan per tab, mengikuti filter tanggal
    counts: Record<StatusTab, number>;
    filters: ServiceRequestFilters;
};

export default function Page({ requests, counts, filters: activeFilters }: PageProps) {
    const filters = useServiceRequestFilters(activeFilters);
    const detailDialog = useDialogState<ServiceRequest>();
    const approveDialog = useDialogState<ServiceRequest>();
    // Pesan dari server jika approve ditolak (mis. sudah di-approve supervisor dari PWA)
    const errorDialog = useDialogState<string>();
    const [approving, setApproving] = useState(false);
    const deleteDialog = useDialogState<ServiceRequest>();
    const [deleting, setDeleting] = useState(false);
    const rejectDialog = useDialogState<ServiceRequest>();

    // Dialog detail ditutup dulu karena isinya akan berubah setelah approve/tolak.
    // useCallback: ServiceRequestTable di-memo, jadi callback-nya harus stabil
    const closeDetail = detailDialog.close;
    const openApprove = approveDialog.open;
    const confirmApprove = useCallback(
        (request: ServiceRequest) => {
            closeDetail();
            openApprove(request);
        },
        [closeDetail, openApprove],
    );
    const openReject = rejectDialog.open;
    const confirmReject = useCallback(
        (request: ServiceRequest) => {
            closeDetail();
            openReject(request);
        },
        [closeDetail, openReject],
    );

    // Server kembali ke halaman & filter yang sama setelah menolak; error validasi tampil di dialog
    const reject = (request: ServiceRequest, values: RejectFormValues, { close, setErrors }: SubmitHelpers) =>
        router.post(route('service-requests.reject', request.id), values, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: close,
            onError: setErrors,
        });

    // Server kembali ke halaman & filter yang sama setelah approve
    const approve = (request: ServiceRequest) =>
        router.post(
            route('service-requests.approve', request.id),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setApproving(true),
                onError: (errors) => errors.service_request && errorDialog.open(errors.service_request),
                onFinish: () => {
                    setApproving(false);
                    approveDialog.close();
                },
            },
        );

    // Server kembali ke halaman & filter yang sama setelah menghapus
    const deleteRequest = (request: ServiceRequest) =>
        router.delete(route('service-requests.destroy', request.id), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setDeleting(true),
            onFinish: () => {
                setDeleting(false);
                deleteDialog.close();
            },
        });

    const pendingApprove = approveDialog.data;
    const pendingDelete = deleteDialog.data;
    // Belum ada pengajuan sama sekali (bukan karena filter)
    const hasNoRequests = counts.all === 0 && !filters.isFiltered;

    return (
        <AppMainLayout>
            {/* Latar abu-abu memenuhi area konten: selebar (layout memberi margin mx-5) dan setinggi sisa layar (flex-1) */}
            <div className="-mx-5 flex-1 bg-[#F7F7F8] px-5 py-6 sm:px-8">
                <div className="flex flex-col gap-6">
                    <PageHeader
                        breadcrumb={['Laporan', 'Pengajuan Service']}
                        title="Pengajuan Service"
                        description="Pengajuan service kendaraan dari aplikasi pengemudi beserta status persetujuannya"
                    />

                    <section aria-label="Daftar pengajuan service" className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
                        <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 border-b border-[#ECECEF] px-5 pt-3">
                            <FilterTabs
                                value={filters.tab}
                                items={STATUS_TABS}
                                counts={counts}
                                onChange={filters.setTab}
                                label="Filter status pengajuan"
                            />
                            <div className="w-full pb-3 sm:w-auto">
                                <DateRangePicker
                                    value={filters.range}
                                    onChange={filters.setRange}
                                    placeholder="Semua tanggal service"
                                    className="w-full sm:w-72"
                                />
                            </div>
                        </div>

                        {/* Tabel diredupkan selama data halaman/filter berikutnya dimuat */}
                        <div aria-busy={filters.loading} className={cn('transition-opacity', filters.loading && 'opacity-60')}>
                            {requests.data.length > 0 ? (
                                <ServiceRequestTable
                                    requests={requests.data}
                                    onDetail={detailDialog.open}
                                    onApprove={confirmApprove}
                                    onReject={confirmReject}
                                    onDelete={deleteDialog.open}
                                />
                            ) : hasNoRequests ? (
                                <EmptyState
                                    icon={Wrench}
                                    title="Belum ada pengajuan service"
                                    description="Pengajuan muncul setelah pengemudi mengajukan service dari aplikasi pengemudi."
                                />
                            ) : (
                                <EmptyState
                                    title="Tidak ada pengajuan yang cocok"
                                    description="Coba ubah rentang tanggal atau status."
                                    action={filters.isFiltered ? { label: 'Reset filter', onClick: filters.resetFilters } : undefined}
                                />
                            )}
                        </div>

                        <ListPagination page={requests} noun="pengajuan" onPageChange={filters.setPage} disabled={filters.loading} />
                    </section>
                </div>
            </div>

            {detailDialog.data && (
                <ServiceRequestDetailDialog
                    request={detailDialog.data}
                    open={detailDialog.isOpen}
                    onOpenChange={detailDialog.onOpenChange}
                    onApprove={confirmApprove}
                    onReject={confirmReject}
                />
            )}
            {rejectDialog.data && (
                <RejectDialog
                    key={rejectDialog.data.id}
                    request={rejectDialog.data}
                    open={rejectDialog.isOpen}
                    onOpenChange={rejectDialog.onOpenChange}
                    onSubmit={reject}
                />
            )}
            <ConfirmDialog
                title="Approve pengajuan service?"
                description={
                    pendingApprove
                        ? `Pengajuan ${pendingApprove.plate_number} dari ${pendingApprove.driver_name ?? '-'} untuk tanggal ${formatDate(pendingApprove.service_date)} akan disetujui atas nama Anda.`
                        : ''
                }
                confirmLabel="Approve"
                open={approveDialog.isOpen}
                onOpenChange={approveDialog.onOpenChange}
                loading={approving}
                onConfirm={() => pendingApprove && approve(pendingApprove)}
            />
            <ConfirmDialog
                title="Hapus pengajuan service?"
                description={
                    pendingDelete
                        ? `Pengajuan ${pendingDelete.plate_number} dari ${pendingDelete.driver_name ?? '-'} untuk tanggal ${formatDate(pendingDelete.service_date)} akan dihapus. Aksi ini tidak dapat diurungkan.`
                        : ''
                }
                confirmLabel="Hapus"
                destructive
                open={deleteDialog.isOpen}
                onOpenChange={deleteDialog.onOpenChange}
                loading={deleting}
                onConfirm={() => pendingDelete && deleteRequest(pendingDelete)}
            />
            <Dialog open={errorDialog.isOpen} onOpenChange={errorDialog.onOpenChange}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Pengajuan tidak bisa di-approve</DialogTitle>
                        <DialogDescription>{errorDialog.data}</DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button">Mengerti</Button>
                        </DialogClose>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppMainLayout>
    );
}
