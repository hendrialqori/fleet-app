import { ClipboardList } from 'lucide-react';
import { useState } from 'react';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { activityLogs } from '@/data/activity-logs';
import { vehicles } from '@/data/drivers';
import { useDialogState } from '@/hooks/use-dialog-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import { formatDateTime } from '@/lib/format';
import type { ActivityLog } from '@/types/activity-log';
import { LogTable } from './components/log-table';
import { LogToolbar } from './components/log-toolbar';
import { useLogFilters } from './hooks/use-log-filters';

export default function Page() {
    // TODO: ganti data dummy dengan props dari controller saat endpoint log aktivitas tersedia
    const [logs, setLogs] = useState<ActivityLog[]>(activityLogs);
    const filters = useLogFilters(logs);
    const deleteDialog = useDialogState<ActivityLog>();

    // TODO: kirim router.delete ke endpoint log aktivitas; sementara hanya menghapus dari data dummy di halaman
    const deleteLog = (log: ActivityLog) => {
        setLogs((current) => current.filter((item) => item.id !== log.id));

        deleteDialog.close();
    };

    const pendingDelete = deleteDialog.data;

    return (
        <AppMainLayout>
            {/* Latar abu-abu selebar area konten (layout memberi margin mx-5) */}
            <div className="-mx-5 min-h-full bg-[#F7F7F8] px-5 py-6 sm:px-8">
                <div className="flex flex-col gap-6">
                    <PageHeader
                        breadcrumb={['Laporan', 'Log Aktivitas Driver']}
                        title="Log Aktivitas Driver"
                        description="Monitoring riwayat perjalanan, odometer, dan catatan pengisian BBM kendaraan"
                    />

                    <section aria-label="Daftar log aktivitas" className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
                        <LogToolbar
                            tab={filters.tab}
                            counts={filters.counts}
                            range={filters.range}
                            plateSelection={filters.plateSelection}
                            plateOptions={vehicles}
                            onTabChange={filters.setTab}
                            onRangeChange={filters.setRange}
                            onPlatesChange={filters.setPlates}
                        />

                        {filters.rows.length > 0 ? (
                            <LogTable logs={filters.rows} onDelete={deleteDialog.open} />
                        ) : logs.length === 0 ? (
                            <EmptyState
                                icon={ClipboardList}
                                title="Belum ada log aktivitas"
                                description="Log muncul setelah pengemudi mengirim laporan dari aplikasi pengemudi."
                            />
                        ) : (
                            <EmptyState
                                title="Tidak ada log yang cocok"
                                description="Coba ubah rentang tanggal atau filter kendaraan."
                                action={filters.isFiltered ? { label: 'Reset filter', onClick: filters.resetFilters } : undefined}
                            />
                        )}

                        <footer className="text-muted-foreground border-t border-[#F0F0F2] px-5 py-3 text-sm">
                            Menampilkan {filters.rows.length} dari {logs.length} log
                        </footer>
                    </section>
                </div>
            </div>

            <ConfirmDialog
                title="Hapus log aktivitas?"
                description={
                    pendingDelete
                        ? `Log ${pendingDelete.plate_number} pada ${formatDateTime(pendingDelete.recorded_at)} akan dihapus. Aksi ini tidak dapat diurungkan.`
                        : ''
                }
                confirmLabel="Hapus"
                destructive
                open={deleteDialog.isOpen}
                onOpenChange={deleteDialog.onOpenChange}
                onConfirm={() => pendingDelete && deleteLog(pendingDelete)}
            />
        </AppMainLayout>
    );
}
