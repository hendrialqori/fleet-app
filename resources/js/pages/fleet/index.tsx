import { router } from '@inertiajs/react';
import { format } from 'date-fns';
import { Plus, Truck } from 'lucide-react';
import { useState } from 'react';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { PhotoAvatar } from '@/components/photo-avatar';
import { PhotoPreviewDialog } from '@/components/photo-preview-dialog';
import { RowActionsMenu } from '@/components/row-actions-menu';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useDialogState } from '@/hooks/use-dialog-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import type { SubmitHelpers } from '@/types/rbac';
import type { Vehicle } from '@/types/vehicle';
import { VehicleFormDialog } from './components/vehicle-form-dialog';
import type { VehicleFormValues } from './schema/vehicle';

type PageProps = {
    vehicles: Vehicle[];
};

// Bentuk body request sesuai App\Http\Requests\Vehicle\VehicleRequest (dikirim sebagai multipart karena ada file)
const toPayload = ({ plateNumber, brandModel, photo, removePhoto }: VehicleFormValues) => ({
    plate_number: plateNumber,
    brand_model: brandModel,
    ...(photo ? { photo } : {}),
    remove_photo: removePhoto,
});

const submitOptions = ({ close, setErrors }: SubmitHelpers) => ({
    preserveScroll: true,
    forceFormData: true,
    onSuccess: close,
    onError: setErrors,
});

export default function Page({ vehicles }: PageProps) {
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
            onStart: () => setDeleting(true),
            onFinish: () => {
                setDeleting(false);
                deleteDialog.close();
            },
        });

    const pendingDelete = deleteDialog.data;

    return (
        <AppMainLayout>
            <Card>
                <CardHeader>
                    <CardTitle>Kendaraan</CardTitle>
                    <CardDescription>Kelola data kendaraan armada</CardDescription>
                    <CardAction>
                        <Button onClick={() => formDialog.open(null)}>
                            <Plus />
                            Tambah Kendaraan
                        </Button>
                    </CardAction>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Avatar</TableHead>
                                <TableHead>Nomor Polisi</TableHead>
                                <TableHead>Merek & Model</TableHead>
                                <TableHead>Dibuat</TableHead>
                                <TableHead className="pr-5 text-right">Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {vehicles.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={5} className="text-muted-foreground py-10 text-center">
                                        Belum ada kendaraan
                                    </TableCell>
                                </TableRow>
                            )}
                            {vehicles.map((vehicle) => (
                                <TableRow key={vehicle.id}>
                                    <TableCell>
                                        <PhotoAvatar
                                            src={vehicle.photo_url}
                                            alt={`foto ${vehicle.plate_number}`}
                                            fallback={<Truck className="size-1/2" />}
                                            onPreview={() => photoDialog.open(vehicle)}
                                        />
                                    </TableCell>
                                    <TableCell className="font-medium whitespace-nowrap">{vehicle.plate_number}</TableCell>
                                    <TableCell>{vehicle.brand_model}</TableCell>
                                    <TableCell className="whitespace-nowrap">
                                        {vehicle.created_at ? format(new Date(vehicle.created_at), 'dd/MM/yyyy HH:mm') : '-'}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <RowActionsMenu
                                            label={vehicle.plate_number}
                                            onEdit={() => formDialog.open(vehicle)}
                                            onDelete={() => deleteDialog.open(vehicle)}
                                        />
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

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
