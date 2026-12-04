import { router } from '@inertiajs/react';
import { Plus, UserRound } from 'lucide-react';
import { useCallback, useState } from 'react';

import { ActivityLogSheet } from '@/components/activity-log-sheet';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { EmptyState } from '@/components/empty-state';
import { FilterTabs } from '@/components/filter-tabs';
import { Guard } from '@/components/guard';
import { ListPagination } from '@/components/list-pagination';
import { PageHeader } from '@/components/page-header';
import { PhotoPreviewDialog } from '@/components/photo-preview-dialog';
import { SearchInput } from '@/components/search-input';
import { Button } from '@/components/ui/button';
import { useDialogState } from '@/hooks/use-dialog-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import { cn } from '@/lib/utils';
import type { Driver } from '@/types/driver';
import type { Paginated } from '@/types/pagination';
import type { SubmitHelpers } from '@/types/rbac';
import { DriverFormDialog } from './components/driver-form-dialog';
import { DriverTable, type DriverAction } from './components/driver-table';
import { useDriverFilters } from './hooks/use-driver-filters';
import { DRIVER_TABS, type DriverFilters, type DriverTab } from './lib/filters';
import type { DriverFormValues } from './schema/driver';

type PageProps = {
    drivers: Paginated<Driver>;
    // Jumlah pengemudi per tab, mengikuti pencarian
    counts: Record<DriverTab, number>;
    filters: DriverFilters;
};

// Bentuk body request sesuai App\Http\Requests\Driver\DriverRequest (dikirim sebagai multipart karena ada file)
const toPayload = ({ username, fullname, position, password, photo, removePhoto }: DriverFormValues) => ({
    username,
    fullname,
    position,
    password: password ?? '',
    ...(photo ? { photo } : {}),
    remove_photo: removePhoto,
});

// Server kembali ke halaman & filter yang sama; preserveState agar input pencarian tidak hilang
const submitOptions = ({ close, setErrors }: SubmitHelpers) => ({
    preserveScroll: true,
    preserveState: true,
    forceFormData: true,
    onSuccess: close,
    onError: setErrors,
});

export default function Page({ drivers, counts, filters: activeFilters }: PageProps) {
    const filters = useDriverFilters(activeFilters);
    // Belum ada pengemudi sama sekali (bukan karena filter)
    const hasNoDrivers = drivers.total === 0 && !filters.isFiltered;

    const formDialog = useDialogState<Driver>();
    const confirmDialog = useDialogState<{ action: DriverAction; driver: Driver }>();
    const photoDialog = useDialogState<Driver>();
    const activityDialog = useDialogState<Driver>();
    const [pending, setPending] = useState(false);

    const saveDriver = (values: DriverFormValues, helpers: SubmitHelpers) => {
        const driver = formDialog.data;

        if (driver) {
            // File tidak bisa dikirim lewat PUT multipart, jadi pakai POST + _method (method spoofing)
            router.post(route('drivers.update', driver.id), { ...toPayload(values), _method: 'put' }, submitOptions(helpers));
        } else {
            router.post(route('drivers.store'), toPayload(values), submitOptions(helpers));
        }
    };

    // useCallback: DriverTable di-memo, jadi callback-nya harus stabil
    const openConfirm = confirmDialog.open;
    const confirmAction = useCallback((action: DriverAction, driver: Driver) => openConfirm({ action, driver }), [openConfirm]);

    // Dialog konfirmasi tetap terbuka dengan spinner sampai request selesai
    const visitOptions = {
        preserveScroll: true,
        preserveState: true,
        onStart: () => setPending(true),
        onFinish: () => {
            setPending(false);
            confirmDialog.close();
        },
    };

    const confirmConfigs: Record<
        DriverAction,
        { title: string; description: (driver: Driver) => string; label: string; destructive?: boolean; run: (driver: Driver) => void }
    > = {
        verify: {
            title: 'Aktifkan pengemudi?',
            description: (driver) => `${driver.fullname} (${driver.username}) akan bisa login di aplikasi pengemudi.`,
            label: 'Aktifkan',
            run: (driver) => router.post(route('drivers.verification.store', driver.id), {}, visitOptions),
        },
        deactivate: {
            title: 'Nonaktifkan pengemudi?',
            description: (driver) => `${driver.fullname} (${driver.username}) tidak akan bisa login di aplikasi pengemudi.`,
            label: 'Nonaktifkan',
            destructive: true,
            run: (driver) => router.delete(route('drivers.verification.destroy', driver.id), visitOptions),
        },
        delete: {
            title: 'Hapus pengemudi?',
            description: (driver) => `Data dan foto ${driver.fullname} (${driver.username}) akan dihapus. Aksi ini tidak dapat diurungkan.`,
            label: 'Hapus',
            destructive: true,
            run: (driver) => router.delete(route('drivers.destroy', driver.id), visitOptions),
        },
    };

    const confirming = confirmDialog.data;
    const confirmConfig = confirming ? confirmConfigs[confirming.action] : null;

    return (
        <AppMainLayout>
            {/* Latar abu-abu memenuhi area konten: selebar (layout memberi margin mx-5) dan setinggi sisa layar (flex-1) */}
            <div className="-mx-5 flex-1 bg-[#F7F7F8] px-5 py-6 sm:px-8">
                <div className="flex flex-col gap-6">
                    <PageHeader
                        breadcrumb={['Master Data', 'Pengemudi']}
                        title="Pengemudi"
                        description="Kelola akun login aplikasi pengemudi"
                        actions={
                            <Guard allow="drivers:create">
                                <Button type="button" onClick={() => formDialog.open(null)}>
                                    <Plus />
                                    Tambah Pengemudi
                                </Button>
                            </Guard>
                        }
                    />

                    <section aria-label="Daftar pengemudi" className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
                        <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 border-b border-[#ECECEF] px-5 pt-3">
                            <FilterTabs
                                value={filters.tab}
                                items={DRIVER_TABS}
                                counts={counts}
                                onChange={filters.setTab}
                                label="Filter status pengemudi"
                            />
                            <div className="w-full pb-3 sm:w-auto">
                                <SearchInput
                                    id="driver-search"
                                    label="Cari pengemudi"
                                    placeholder="Cari nama atau username…"
                                    value={filters.query}
                                    onChange={filters.setQuery}
                                />
                            </div>
                        </div>

                        {/* Tabel diredupkan selama data halaman/filter berikutnya dimuat */}
                        <div aria-busy={filters.loading} className={cn('transition-opacity', filters.loading && 'opacity-60')}>
                            {drivers.data.length > 0 ? (
                                <DriverTable
                                    drivers={drivers.data}
                                    onEdit={formDialog.open}
                                    onAction={confirmAction}
                                    onPreviewPhoto={photoDialog.open}
                                    onShowActivity={activityDialog.open}
                                />
                            ) : hasNoDrivers ? (
                                <EmptyState
                                    icon={UserRound}
                                    title="Belum ada pengemudi"
                                    description="Tambahkan pengemudi pertama dengan tombol Tambah Pengemudi."
                                />
                            ) : (
                                <EmptyState
                                    title="Tidak ada pengemudi yang cocok"
                                    description="Coba kata kunci lain atau ubah filter status."
                                    action={filters.isFiltered ? { label: 'Reset filter', onClick: filters.resetFilters } : undefined}
                                />
                            )}
                        </div>

                        <ListPagination page={drivers} noun="pengemudi" onPageChange={filters.setPage} disabled={filters.loading} />
                    </section>
                </div>
            </div>

            <PhotoPreviewDialog
                title={photoDialog.data?.fullname ?? ''}
                description={photoDialog.data?.username}
                src={photoDialog.data?.photo_url ?? null}
                open={photoDialog.isOpen}
                onOpenChange={photoDialog.onOpenChange}
            />
            <ActivityLogSheet
                title={activityDialog.data?.fullname ?? ''}
                description={activityDialog.data?.username}
                url={activityDialog.data ? route('drivers.activity-logs.index', activityDialog.data.id) : null}
                open={activityDialog.isOpen}
                onOpenChange={activityDialog.onOpenChange}
            />
            <DriverFormDialog
                key={formDialog.key}
                driver={formDialog.data}
                open={formDialog.isOpen}
                onOpenChange={formDialog.onOpenChange}
                onSubmit={saveDriver}
            />
            <ConfirmDialog
                title={confirmConfig?.title ?? ''}
                description={confirming && confirmConfig ? confirmConfig.description(confirming.driver) : ''}
                confirmLabel={confirmConfig?.label ?? ''}
                destructive={confirmConfig?.destructive}
                open={confirmDialog.isOpen}
                onOpenChange={confirmDialog.onOpenChange}
                loading={pending}
                onConfirm={() => confirming && confirmConfig?.run(confirming.driver)}
            />
        </AppMainLayout>
    );
}
