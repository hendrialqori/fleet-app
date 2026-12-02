import { router } from '@inertiajs/react';
import { Plus, Truck } from 'lucide-react';
import { useState } from 'react';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { EmptyState } from '@/components/empty-state';
import { Guard } from '@/components/guard';
import { ListPagination } from '@/components/list-pagination';
import { PageHeader } from '@/components/page-header';
import { PhotoPreviewDialog } from '@/components/photo-preview-dialog';
import { Button } from '@/components/ui/button';
import { useDialogState } from '@/hooks/use-dialog-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import { cn } from '@/lib/utils';
import type { LocationOption } from '@/types/location';
import type { Paginated } from '@/types/pagination';
import type { SubmitHelpers } from '@/types/rbac';
import type { Vehicle } from '@/types/vehicle';
import { VehicleFormDialog } from './components/vehicle-form-dialog';
import { VehicleTable } from './components/vehicle-table';
import { VehicleToolbar } from './components/vehicle-toolbar';
import { useVehicleFilters } from './hooks/use-vehicle-filters';
import type { VehicleFilters } from './lib/filters';
import type { VehicleFormValues } from './schema/vehicle';

type PageProps = {
    vehicles: Paginated<Vehicle>;
    filters: VehicleFilters;
    // Pilihan lokasi untuk form & filter (tabel locations)
    locations: LocationOption[];
};

// Bentuk body request sesuai App\Http\Requests\Vehicle\VehicleRequest (dikirim sebagai multipart karena ada file)
const toPayload = ({ plateNumber, brandModel, locationId, photo, removePhoto }: VehicleFormValues) => ({
    plate_number: plateNumber,
    brand_model: brandModel,
    // String kosong = tanpa lokasi (server mengubahnya menjadi null); null bisa tidak terkirim di multipart
    location_id: locationId ?? '',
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

export default function Page({ vehicles, filters: activeFilters, locations }: PageProps) {
    const filters = useVehicleFilters(activeFilters);
    // Belum ada kendaraan sama sekali (bukan karena filter)
    const hasNoVehicles = vehicles.total === 0 && !filters.isFiltered;

    const formDialog = useDialogState<Vehicle>();
    const deleteDialog = useDialogState<Vehicle>();
    const photoDialog = useDialogState<Vehicle>();
    const [deleting, setDeleting] = useState(false);

    const saveVehicle = (values: VehicleFormValues, helpers: SubmitHelpers) => {
        const vehicle = formDialog.data;

        if (vehicle) {
            // File tidak bisa dikirim lewat PUT multipart, jadi pakai POST + _method (method spoofing)
            router.post(route('vehicles.update', vehicle.id), { ...toPayload(values), _method: 'put' }, submitOptions(helpers));
        } else {
            router.post(route('vehicles.store'), toPayload(values), submitOptions(helpers));
        }
    };

    // Dialog konfirmasi tetap terbuka dengan spinner sampai request selesai
    const deleteVehicle = (vehicle: Vehicle) =>
        router.delete(route('vehicles.destroy', vehicle.id), {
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
                        breadcrumb={['Master Data', 'Kendaraan']}
                        title="Kendaraan"
                        description="Kelola data kendaraan armada"
                        actions={
                            <Guard allow="vehicles:create">
                                <Button type="button" onClick={() => formDialog.open(null)}>
                                    <Plus />
                                    Tambah Kendaraan
                                </Button>
                            </Guard>
                        }
                    />

                    <section aria-label="Daftar kendaraan" className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
                        <VehicleToolbar
                            query={filters.query}
                            location={filters.location}
                            locations={locations}
                            onQueryChange={filters.setQuery}
                            onLocationChange={filters.setLocation}
                        />

                        {/* Tabel diredupkan selama data halaman/filter berikutnya dimuat */}
                        <div aria-busy={filters.loading} className={cn('transition-opacity', filters.loading && 'opacity-60')}>
                            {vehicles.data.length > 0 ? (
                                <VehicleTable
                                    vehicles={vehicles.data}
                                    onEdit={formDialog.open}
                                    onDelete={deleteDialog.open}
                                    onPreviewPhoto={photoDialog.open}
                                />
                            ) : hasNoVehicles ? (
                                <EmptyState
                                    icon={Truck}
                                    title="Belum ada kendaraan"
                                    description="Tambahkan kendaraan pertama dengan tombol Tambah Kendaraan."
                                />
                            ) : (
                                <EmptyState
                                    title="Tidak ada kendaraan yang cocok"
                                    description="Coba nomor polisi, merek, atau lokasi lain."
                                    action={filters.isFiltered ? { label: 'Reset filter', onClick: filters.resetFilters } : undefined}
                                />
                            )}
                        </div>

                        <ListPagination page={vehicles} noun="kendaraan" onPageChange={filters.setPage} disabled={filters.loading} />
                    </section>
                </div>
            </div>

            <PhotoPreviewDialog
                title={photoDialog.data?.plate_number ?? ''}
                description={photoDialog.data?.brand_model}
                src={photoDialog.data?.photo_url ?? null}
                open={photoDialog.isOpen}
                onOpenChange={photoDialog.onOpenChange}
            />
            <VehicleFormDialog
                key={formDialog.key}
                vehicle={formDialog.data}
                locations={locations}
                open={formDialog.isOpen}
                onOpenChange={formDialog.onOpenChange}
                onSubmit={saveVehicle}
            />
            <ConfirmDialog
                title="Hapus kendaraan?"
                description={
                    pendingDelete
                        ? `Kendaraan ${pendingDelete.plate_number} (${pendingDelete.brand_model}) akan dihapus. Aksi ini tidak dapat diurungkan.`
                        : ''
                }
                confirmLabel="Hapus"
                destructive
                open={deleteDialog.isOpen}
                onOpenChange={deleteDialog.onOpenChange}
                loading={deleting}
                onConfirm={() => pendingDelete && deleteVehicle(pendingDelete)}
            />
        </AppMainLayout>
    );
}
