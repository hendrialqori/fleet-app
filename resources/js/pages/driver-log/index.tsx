import { router } from '@inertiajs/react';
import { ClipboardList, Plus } from 'lucide-react';
import { useState } from 'react';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { EmptyState } from '@/components/empty-state';
import { Guard } from '@/components/guard';
import { ListPagination } from '@/components/list-pagination';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useDialogState } from '@/hooks/use-dialog-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DriverLog } from '@/types/driver-log';
import type { Paginated } from '@/types/pagination';
import type { SubmitHelpers } from '@/types/rbac';
import { AddLogDialog, type DriverOption } from './components/add-log-dialog';
import { EditLogDialog } from './components/edit-log-dialog';
import { LogDetailDialog } from './components/log-detail-dialog';
import { LogTable } from './components/log-table';
import { LogToolbar } from './components/log-toolbar';
import { PhotoGalleryDialog } from './components/photo-gallery-dialog';
import { useLogFilters } from './hooks/use-log-filters';
import type { LogFilters, RefuelTab } from './lib/filters';
import type { DriverLogFormValues, DriverLogPhotoField, EditDriverLogFormValues } from './schema/driver-log';

type PageProps = {
    logs: Paginated<DriverLog>;
    // Jumlah log per tab, mengikuti filter tanggal & kendaraan
    counts: Record<RefuelTab, number>;
    filters: LogFilters;
    // No polisi untuk pilihan filter & form tambah log (tabel vehicles)
    vehicles: string[];
    // Pengemudi untuk form tambah log (tabel drivers)
    drivers: DriverOption[];
};

// Hanya foto yang dipilih yang dikirim; kotak foto yang tidak dikirim tidak berubah
const chosenPhotos = (photos: EditDriverLogFormValues) => Object.fromEntries(Object.entries(photos).filter(([, file]) => file !== null));

// Bentuk body request sesuai App\Http\Requests\DriverLog\StoreDriverLogRequest (multipart karena ada file)
const toPayload = ({ driverId, loggedAt, plateNumber, ...photos }: DriverLogFormValues) => ({
    driver_id: driverId,
    logged_at: loggedAt,
    plate_number: plateNumber,
    ...chosenPhotos(photos),
});

// Server kembali ke halaman & filter yang sama setelah menyimpan
const submitOptions = ({ close, setErrors }: SubmitHelpers) => ({
    preserveScroll: true,
    preserveState: true,
    forceFormData: true,
    onSuccess: close,
    onError: setErrors,
});

export default function Page({ logs, counts, filters: activeFilters, vehicles, drivers }: PageProps) {
    const filters = useLogFilters(activeFilters);
    const addDialog = useDialogState<null>();
    const detailDialog = useDialogState<DriverLog>();
    const editDialog = useDialogState<DriverLog>();
    const deleteDialog = useDialogState<DriverLog>();
    // Satu galeri pratinjau untuk semua thumbnail foto di tabel (foto yang diklik + log-nya)
    const photoDialog = useDialogState<{ log: DriverLog; key: DriverLogPhotoField }>();
    const [deleting, setDeleting] = useState(false);

    const addLog = (values: DriverLogFormValues, helpers: SubmitHelpers) =>
        router.post(route('driver-logs.store'), toPayload(values), submitOptions(helpers));

    // Sesuai App\Http\Requests\DriverLog\UpdateDriverLogRequest (hanya foto);
    // file tidak bisa dikirim lewat PUT multipart, jadi pakai POST + _method (method spoofing)
    const updateLog = (log: DriverLog, values: EditDriverLogFormValues, helpers: SubmitHelpers) =>
        router.post(route('driver-logs.update', log.id), { ...chosenPhotos(values), _method: 'put' }, submitOptions(helpers));

    // Server mengembalikan ke halaman & filter yang sama setelah menghapus
    const deleteLog = (log: DriverLog) =>
        router.delete(route('driver-logs.destroy', log.id), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setDeleting(true),
            onFinish: () => {
                setDeleting(false);
                deleteDialog.close();
            },
        });

    const pendingDelete = deleteDialog.data;
    // Belum ada log sama sekali (bukan karena filter)
    const hasNoLogs = counts.all === 0 && !filters.isFiltered;

    return (
        <AppMainLayout>
            {/* Latar abu-abu memenuhi area konten: selebar (layout memberi margin mx-5) dan setinggi sisa layar (flex-1) */}
            <div className="-mx-5 flex-1 bg-[#F7F7F8] px-5 py-6 sm:px-8">
                <div className="flex flex-col gap-6">
                    <PageHeader
                        breadcrumb={['Laporan', 'Log Aktivitas Pengemudi']}
                        title="Log Aktivitas Pengemudi"
                        description="Monitoring riwayat perjalanan, odometer, dan catatan pengisian BBM kendaraan"
                        actions={
                            <Guard allow="driver-logs:create">
                                <Button type="button" onClick={() => addDialog.open(null)}>
                                    <Plus />
                                    Tambah Log
                                </Button>
                            </Guard>
                        }
                    />

                    <section aria-label="Daftar log aktivitas" className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
                        <LogToolbar
                            tab={filters.tab}
                            counts={counts}
                            range={filters.range}
                            plateSelection={filters.plateSelection}
                            plateOptions={vehicles}
                            onTabChange={filters.setTab}
                            onRangeChange={filters.setRange}
                            onPlatesChange={filters.setPlates}
                        />

                        {/* Tabel diredupkan selama data halaman/filter berikutnya dimuat */}
                        <div aria-busy={filters.loading} className={cn('transition-opacity', filters.loading && 'opacity-60')}>
                            {logs.data.length > 0 ? (
                                <LogTable
                                    logs={logs.data}
                                    onDetail={detailDialog.open}
                                    onEdit={editDialog.open}
                                    onDelete={deleteDialog.open}
                                    onPreviewPhoto={photoDialog.open}
                                />
                            ) : hasNoLogs ? (
                                <EmptyState
                                    icon={ClipboardList}
                                    title="Belum ada log aktivitas"
                                    description="Log muncul setelah pengemudi mengirim laporan dari aplikasi pengemudi."
                                />
                            ) : (
                                <EmptyState
                                    title="Tidak ada log yang cocok"
                                    description="Coba ubah rentang tanggal, filter kendaraan, atau status."
                                    action={filters.isFiltered ? { label: 'Reset filter', onClick: filters.resetFilters } : undefined}
                                />
                            )}
                        </div>

                        <ListPagination page={logs} noun="log" onPageChange={filters.setPage} disabled={filters.loading} />
                    </section>
                </div>
            </div>

            {photoDialog.data && (
                <PhotoGalleryDialog
                    key={`photo-${photoDialog.key}`}
                    log={photoDialog.data.log}
                    initialKey={photoDialog.data.key}
                    open={photoDialog.isOpen}
                    onOpenChange={photoDialog.onOpenChange}
                />
            )}
            {detailDialog.data && <LogDetailDialog log={detailDialog.data} open={detailDialog.isOpen} onOpenChange={detailDialog.onOpenChange} />}
            {editDialog.data && (
                <EditLogDialog
                    key={`edit-${editDialog.key}`}
                    log={editDialog.data}
                    open={editDialog.isOpen}
                    onOpenChange={editDialog.onOpenChange}
                    onSubmit={(values, helpers) => editDialog.data && updateLog(editDialog.data, values, helpers)}
                />
            )}
            <AddLogDialog
                key={addDialog.key}
                drivers={drivers}
                vehicles={vehicles}
                open={addDialog.isOpen}
                onOpenChange={addDialog.onOpenChange}
                onSubmit={addLog}
            />
            <ConfirmDialog
                title="Hapus log aktivitas?"
                description={
                    pendingDelete
                        ? `Log ${pendingDelete.plate_number ?? '-'} pada ${formatDateTime(pendingDelete.created_at)} beserta fotonya akan dihapus. Aksi ini tidak dapat diurungkan.`
                        : ''
                }
                confirmLabel="Hapus"
                destructive
                open={deleteDialog.isOpen}
                onOpenChange={deleteDialog.onOpenChange}
                loading={deleting}
                onConfirm={() => pendingDelete && deleteLog(pendingDelete)}
            />
        </AppMainLayout>
    );
}
