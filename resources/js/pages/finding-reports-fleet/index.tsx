import { router } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { useState } from 'react';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { DateRangePicker } from '@/components/date-range-picker';
import { EmptyState } from '@/components/empty-state';
import { Guard } from '@/components/guard';
import { ListPagination } from '@/components/list-pagination';
import { PageHeader } from '@/components/page-header';
import { useDialogState } from '@/hooks/use-dialog-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/pagination';
import { FindingReportSheet } from './components/finding-report-sheet';
import { PdfPreviewSheet } from './components/pdf-preview-sheet';
import { ReportTable } from './components/report-table';
import type { FindingReport } from './components/types';
import { useReportFilters } from './hooks/use-report-filters';
import type { ReportFilters } from './lib/filters';

type PageProps = {
    reports: Paginated<FindingReport>;
    filters: ReportFilters;
    // false jika belum ada laporan sama sekali (bukan karena filter tanggal)
    has_reports: boolean;
    // Pilihan di form temuan: no polisi (tabel vehicles) dan nama driver (tabel drivers)
    vehicles: string[];
    drivers: string[];
};

/**
 * Unggah PDF laporan yang sudah jadi (sesuai App\Http\Requests\FindingReport\FindingReportRequest).
 * Dibungkus Promise agar sheet form bisa menunggu hasilnya sebelum ditutup.
 */
const uploadReport = (file: File) =>
    new Promise<void>((resolve, reject) => {
        let settled = false;

        router.post(
            route('finding-reports.store'),
            { file },
            {
                preserveScroll: true,
                preserveState: true,
                forceFormData: true,
                onSuccess: () => {
                    settled = true;
                    resolve();
                },
                onError: (errors) => {
                    settled = true;
                    reject(new Error(errors.file ?? 'Gagal menyimpan laporan. Coba lagi.'));
                },
                // Mis. koneksi terputus: tidak ada onSuccess maupun onError
                onFinish: () => {
                    if (!settled) reject(new Error('Gagal mengunggah laporan. Periksa koneksi lalu coba lagi.'));
                },
            },
        );
    });

export default function Page({ reports, filters: activeFilters, has_reports: hasReports, vehicles, drivers }: PageProps) {
    const filters = useReportFilters(activeFilters);
    const [preview, setPreview] = useState<FindingReport | null>(null);
    const deleteDialog = useDialogState<FindingReport>();
    const [deleting, setDeleting] = useState(false);

    // Dialog konfirmasi tetap terbuka dengan spinner sampai request selesai
    const deleteReport = (report: FindingReport) =>
        router.delete(route('finding-reports.destroy', report.id), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setDeleting(true),
            onFinish: () => {
                setDeleting(false);
                deleteDialog.close();
            },
        });

    const pendingDelete = deleteDialog.data;

    return (
        <AppMainLayout>
            {/* Latar abu-abu memenuhi area konten: selebar (layout memberi margin mx-5) dan setinggi sisa layar (flex-1) */}
            <div className="-mx-5 flex-1 bg-[#F7F7F8] px-5 py-6 sm:px-8">
                <div className="flex flex-col gap-6">
                    <PageHeader
                        breadcrumb={['Laporan', 'Temuan Admin Fleet']}
                        title="Laporan Temuan"
                        description="Daftar laporan temuan monitoring cartrack dalam format PDF"
                        actions={
                            <Guard allow="finding-reports:create">
                                <FindingReportSheet vehicles={vehicles} drivers={drivers} onSave={uploadReport} />
                            </Guard>
                        }
                    />

                    <section aria-label="Daftar laporan temuan" className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
                        {/* Laporan tidak punya status, jadi toolbar hanya berisi filter tanggal */}
                        <div className="flex justify-end border-b border-[#ECECEF] px-5 py-3">
                            <DateRangePicker
                                value={filters.range}
                                onChange={filters.setRange}
                                placeholder="Semua tanggal"
                                className="w-full sm:w-72"
                            />
                        </div>

                        {/* Tabel diredupkan selama data halaman/rentang berikutnya dimuat */}
                        <div aria-busy={filters.loading} className={cn('transition-opacity', filters.loading && 'opacity-60')}>
                            {reports.data.length > 0 ? (
                                <ReportTable reports={reports.data} onPreview={setPreview} onDelete={deleteDialog.open} />
                            ) : !hasReports ? (
                                <EmptyState
                                    icon={FileText}
                                    title="Belum ada laporan temuan"
                                    description="Buat laporan pertama dengan tombol Buat Laporan Temuan."
                                />
                            ) : (
                                <EmptyState
                                    title="Tidak ada laporan pada rentang tanggal ini"
                                    description="Coba rentang tanggal lain atau tampilkan semua tanggal."
                                    action={{ label: 'Tampilkan semua tanggal', onClick: filters.showAllDates }}
                                />
                            )}
                        </div>

                        <ListPagination page={reports} noun="laporan" onPageChange={filters.setPage} disabled={filters.loading} />
                    </section>
                </div>
            </div>

            <PdfPreviewSheet report={preview} onOpenChange={(open) => !open && setPreview(null)} />
            <ConfirmDialog
                title="Hapus laporan temuan?"
                description={pendingDelete ? `${pendingDelete.file_name} akan dihapus beserta file PDF-nya. Aksi ini tidak dapat diurungkan.` : ''}
                confirmLabel="Hapus"
                destructive
                open={deleteDialog.isOpen}
                onOpenChange={deleteDialog.onOpenChange}
                loading={deleting}
                onConfirm={() => pendingDelete && deleteReport(pendingDelete)}
            />
        </AppMainLayout>
    );
}
