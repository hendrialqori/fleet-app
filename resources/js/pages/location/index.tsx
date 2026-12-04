import { router } from '@inertiajs/react';
import { MapPin, Plus } from 'lucide-react';
import { useCallback, useState } from 'react';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { EmptyState } from '@/components/empty-state';
import { Guard } from '@/components/guard';
import { ListPagination } from '@/components/list-pagination';
import { PageHeader } from '@/components/page-header';
import { SearchInput } from '@/components/search-input';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useDialogState } from '@/hooks/use-dialog-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import { cn } from '@/lib/utils';
import type { Location } from '@/types/location';
import type { Paginated } from '@/types/pagination';
import type { SubmitHelpers } from '@/types/rbac';
import { LocationFormDialog } from './components/location-form-dialog';
import { LocationTable } from './components/location-table';
import { useLocationFilters } from './hooks/use-location-filters';
import type { LocationFilters } from './lib/filters';
import type { LocationFormValues } from './schema/location';

type PageProps = {
    locations: Paginated<Location>;
    filters: LocationFilters;
};

// Bentuk body request sesuai App\Http\Requests\Location\LocationRequest
const toPayload = ({ name, address }: LocationFormValues) => ({ name, address });

// Server kembali ke halaman & pencarian yang sama; preserveState agar input pencarian tidak hilang
const submitOptions = ({ close, setErrors }: SubmitHelpers) => ({
    preserveScroll: true,
    preserveState: true,
    onSuccess: close,
    onError: setErrors,
});

const inUseMessage = (location: Location) =>
    `Lokasi ${location.name} masih dipakai ${location.vehicles_count} kendaraan. Pindahkan kendaraannya ke lokasi lain terlebih dahulu.`;

export default function Page({ locations, filters: activeFilters }: PageProps) {
    const filters = useLocationFilters(activeFilters);
    // Belum ada lokasi sama sekali (bukan karena pencarian)
    const hasNoLocations = locations.total === 0 && !filters.isFiltered;

    const formDialog = useDialogState<Location>();
    const deleteDialog = useDialogState<Location>();
    // Pesan saat lokasi tidak bisa dihapus (masih dipakai kendaraan)
    const blockedDialog = useDialogState<string>();
    const [deleting, setDeleting] = useState(false);

    const saveLocation = (values: LocationFormValues, helpers: SubmitHelpers) => {
        const location = formDialog.data;

        if (location) {
            router.put(route('locations.update', location.id), toPayload(values), submitOptions(helpers));
        } else {
            router.post(route('locations.store'), toPayload(values), submitOptions(helpers));
        }
    };

    // Lokasi yang masih dipakai langsung dijelaskan, tanpa konfirmasi hapus.
    // useCallback: LocationTable di-memo, jadi callback-nya harus stabil
    const openBlocked = blockedDialog.open;
    const openDelete = deleteDialog.open;
    const requestDelete = useCallback(
        (location: Location) => (location.vehicles_count > 0 ? openBlocked(inUseMessage(location)) : openDelete(location)),
        [openBlocked, openDelete],
    );

    // Server tetap menolak jika lokasi ternyata sudah dipakai (mis. kendaraan ditambahkan dari tab lain)
    const deleteLocation = (location: Location) =>
        router.delete(route('locations.destroy', location.id), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setDeleting(true),
            onError: (errors) => errors.location && blockedDialog.open(errors.location),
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
                        breadcrumb={['Master Data', 'Lokasi']}
                        title="Lokasi"
                        description="Kelola lokasi cabang tempat kendaraan ditempatkan"
                        actions={
                            <Guard allow="locations:create">
                                <Button type="button" onClick={() => formDialog.open(null)}>
                                    <Plus />
                                    Tambah Lokasi
                                </Button>
                            </Guard>
                        }
                    />

                    <section aria-label="Daftar lokasi" className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
                        <div className="flex justify-end border-b border-[#ECECEF] px-5 py-3">
                            <SearchInput
                                id="location-search"
                                label="Cari lokasi"
                                placeholder="Cari nama atau alamat…"
                                value={filters.query}
                                onChange={filters.setQuery}
                            />
                        </div>

                        {/* Tabel diredupkan selama data halaman/pencarian berikutnya dimuat */}
                        <div aria-busy={filters.loading} className={cn('transition-opacity', filters.loading && 'opacity-60')}>
                            {locations.data.length > 0 ? (
                                <LocationTable locations={locations.data} onEdit={formDialog.open} onDelete={requestDelete} />
                            ) : hasNoLocations ? (
                                <EmptyState
                                    icon={MapPin}
                                    title="Belum ada lokasi"
                                    description="Tambahkan lokasi cabang pertama dengan tombol Tambah Lokasi."
                                />
                            ) : (
                                <EmptyState
                                    title="Tidak ada lokasi yang cocok"
                                    description="Coba nama atau alamat lain."
                                    action={filters.isFiltered ? { label: 'Reset pencarian', onClick: filters.resetFilters } : undefined}
                                />
                            )}
                        </div>

                        <ListPagination page={locations} noun="lokasi" onPageChange={filters.setPage} disabled={filters.loading} />
                    </section>
                </div>
            </div>

            <LocationFormDialog
                key={formDialog.key}
                location={formDialog.data}
                open={formDialog.isOpen}
                onOpenChange={formDialog.onOpenChange}
                onSubmit={saveLocation}
            />
            <ConfirmDialog
                title="Hapus lokasi?"
                description={pendingDelete ? `Lokasi ${pendingDelete.name} akan dihapus. Aksi ini tidak dapat diurungkan.` : ''}
                confirmLabel="Hapus"
                destructive
                open={deleteDialog.isOpen}
                onOpenChange={deleteDialog.onOpenChange}
                loading={deleting}
                onConfirm={() => pendingDelete && deleteLocation(pendingDelete)}
            />
            <Dialog open={blockedDialog.isOpen} onOpenChange={blockedDialog.onOpenChange}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Lokasi tidak bisa dihapus</DialogTitle>
                        <DialogDescription>{blockedDialog.data}</DialogDescription>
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
