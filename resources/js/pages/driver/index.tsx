import { router } from '@inertiajs/react';
import { format } from 'date-fns';
import { BadgeCheck, BadgeX, Plus } from 'lucide-react';
import { useState } from 'react';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { PhotoAvatar } from '@/components/photo-avatar';
import { PhotoPreviewDialog } from '@/components/photo-preview-dialog';
import { RowActionsMenu } from '@/components/row-actions-menu';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useDialogState } from '@/hooks/use-dialog-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import { initials } from '@/lib/utils';
import type { Driver } from '@/types/driver';
import type { SubmitHelpers } from '@/types/rbac';
import { DriverFormDialog } from './components/driver-form-dialog';
import type { DriverFormValues } from './schema/driver';

// Aksi yang butuh konfirmasi sebelum request dikirim
type DriverAction = 'verify' | 'deactivate' | 'delete';

type PageProps = {
    drivers: Driver[];
};

// Bentuk body request sesuai App\Http\Requests\Driver\DriverRequest (dikirim sebagai multipart karena ada file)
const toPayload = ({ username, fullname, password, photo, removePhoto }: DriverFormValues) => ({
    username,
    fullname,
    password: password ?? '',
    ...(photo ? { photo } : {}),
    remove_photo: removePhoto,
});

const submitOptions = ({ close, setErrors }: SubmitHelpers) => ({
    preserveScroll: true,
    forceFormData: true,
    onSuccess: close,
    onError: setErrors,
});

const formatDate = (value: string | null) => (value ? format(new Date(value), 'dd/MM/yyyy HH:mm') : '-');

export default function Page({ drivers }: PageProps) {
    const formDialog = useDialogState<Driver>();
    const confirmDialog = useDialogState<{ action: DriverAction; driver: Driver }>();
    const photoDialog = useDialogState<Driver>();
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

    const confirmAction = (action: DriverAction, driver: Driver) => confirmDialog.open({ action, driver });

    // Dialog konfirmasi tetap terbuka dengan spinner sampai request selesai
    const visitOptions = {
        preserveScroll: true,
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
            <Card>
                <CardHeader>
                    <CardTitle>Pengemudi</CardTitle>
                    <CardDescription>Kelola akun login aplikasi pengemudi</CardDescription>
                    <CardAction>
                        <Button onClick={() => formDialog.open(null)}>
                            <Plus />
                            Tambah Pengemudi
                        </Button>
                    </CardAction>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Avatar</TableHead>
                                <TableHead>Nama</TableHead>
                                <TableHead>Username</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Dibuat</TableHead>
                                <TableHead className="pr-5 text-right">Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {drivers.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={6} className="text-muted-foreground py-10 text-center">
                                        Belum ada pengemudi
                                    </TableCell>
                                </TableRow>
                            )}
                            {drivers.map((driver) => (
                                <TableRow key={driver.id}>
                                    <TableCell>
                                        <PhotoAvatar
                                            src={driver.photo_url}
                                            alt={`foto ${driver.fullname}`}
                                            fallback={initials(driver.fullname)}
                                            onPreview={() => photoDialog.open(driver)}
                                        />
                                    </TableCell>
                                    <TableCell className="font-medium">{driver.fullname}</TableCell>
                                    <TableCell>{driver.username}</TableCell>
                                    <TableCell className="whitespace-nowrap">
                                        {driver.verified_at ? (
                                            <Badge className="bg-lime-500 text-white" title={`Diaktifkan ${formatDate(driver.verified_at)}`}>
                                                Aktif
                                            </Badge>
                                        ) : (
                                            <Badge variant="outline" className="text-muted-foreground">
                                                Belum aktif
                                            </Badge>
                                        )}
                                    </TableCell>
                                    <TableCell className="whitespace-nowrap">{formatDate(driver.created_at)}</TableCell>
                                    <TableCell className="text-right">
                                        <RowActionsMenu
                                            label={driver.fullname}
                                            // Aktifkan untuk pengemudi belum aktif, Nonaktifkan untuk yang sudah aktif
                                            actions={[
                                                driver.verified_at
                                                    ? { label: 'Nonaktifkan', icon: <BadgeX />, onClick: () => confirmAction('deactivate', driver) }
                                                    : { label: 'Aktifkan', icon: <BadgeCheck />, onClick: () => confirmAction('verify', driver) },
                                            ]}
                                            onEdit={() => formDialog.open(driver)}
                                            onDelete={() => confirmAction('delete', driver)}
                                        />
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <PhotoPreviewDialog
                title={photoDialog.data?.fullname ?? ''}
                description={photoDialog.data?.username}
                src={photoDialog.data?.photo_url ?? null}
                open={photoDialog.isOpen}
                onOpenChange={photoDialog.onOpenChange}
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
