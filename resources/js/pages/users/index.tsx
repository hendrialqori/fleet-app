import { router, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useCallback, useState } from 'react';

import { ActivityLogSheet } from '@/components/activity-log-sheet';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { EmptyState } from '@/components/empty-state';
import { Guard } from '@/components/guard';
import { ListPagination } from '@/components/list-pagination';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useDialogState } from '@/hooks/use-dialog-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import { cn } from '@/lib/utils';
import type { SharedData } from '@/types';
import type { Paginated } from '@/types/pagination';
import type { Role, SubmitHelpers, User } from '@/types/rbac';
import { CreateUserDialog } from './components/create-user-dialog';
import { EditUserDialog } from './components/edit-user-dialog';
import type { UserAction } from './components/user-table';
import { UserTable } from './components/user-table';
import { UserToolbar } from './components/user-toolbar';
import { useUserFilters } from './hooks/use-user-filters';
import type { StatusTab, UserFilters } from './lib/filters';
import type { UserFormValues } from './schema/user';

type PageProps = {
    users: Paginated<User>;
    // Jumlah user per tab, mengikuti pencarian & filter role
    counts: Record<StatusTab, number>;
    filters: UserFilters;
    roles: Role[];
};

// Bentuk body request sesuai App\Http\Requests\Rbac\UserRequest
const toPayload = ({ name, email, password, roleIds }: UserFormValues) => ({
    name,
    email,
    password: password ?? '',
    role_ids: roleIds,
});

// Server kembali ke halaman & filter yang sama; preserveState agar input pencarian tidak hilang
const submitOptions = ({ close, setErrors }: SubmitHelpers) => ({
    preserveScroll: true,
    preserveState: true,
    onSuccess: close,
    onError: setErrors,
});

export default function Page({ users, counts, filters: activeFilters, roles }: PageProps) {
    const page = usePage<SharedData>();
    const currentUserId = page.props.auth?.user?.id ?? null;

    const createDialog = useDialogState<null>();
    const editDialog = useDialogState<User>();
    const confirmDialog = useDialogState<{ action: UserAction; user: User }>();
    const activityDialog = useDialogState<User>();
    const [pending, setPending] = useState(false);

    const filters = useUserFilters(activeFilters);
    // Belum ada user sama sekali (bukan karena filter)
    const hasNoUsers = users.total === 0 && !filters.isFiltered;

    const createUser = (values: UserFormValues, helpers: SubmitHelpers) =>
        router.post(route('users.store'), toPayload(values), submitOptions(helpers));

    const updateUser = (user: User, values: UserFormValues, helpers: SubmitHelpers) =>
        router.put(route('users.update', user.id), toPayload(values), submitOptions(helpers));

    // useCallback: UserTable di-memo, jadi callback-nya harus stabil
    const openConfirm = confirmDialog.open;
    const confirmAction = useCallback((action: UserAction, user: User) => openConfirm({ action, user }), [openConfirm]);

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
        UserAction,
        { title: string; description: (user: User) => string; label: string; destructive?: boolean; run: (user: User) => void }
    > = {
        verify: {
            title: 'Verifikasi user?',
            description: (user) => `Akun ${user.name} (${user.email}) akan diaktifkan.`,
            label: 'Verifikasi',
            run: (user) => router.post(route('users.verification.store', user.id), {}, visitOptions),
        },
        deactivate: {
            title: 'Nonaktifkan user?',
            description: (user) => `Akun ${user.name} (${user.email}) akan dinonaktifkan dan kembali berstatus belum aktif.`,
            label: 'Nonaktifkan',
            destructive: true,
            run: (user) => router.delete(route('users.verification.destroy', user.id), visitOptions),
        },
        delete: {
            title: 'Hapus user?',
            description: (user) => `Akun ${user.name} (${user.email}) akan dihapus beserta role-nya. Aksi ini tidak dapat diurungkan.`,
            label: 'Hapus',
            destructive: true,
            run: (user) => router.delete(route('users.destroy', user.id), visitOptions),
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
                        breadcrumb={['Hak Akses', 'Pengguna']}
                        title="Pengguna"
                        description="Kelola akun pengguna aplikasi beserta role-nya"
                        actions={
                            <Guard allow="users:create">
                                <Button type="button" onClick={() => createDialog.open(null)}>
                                    <Plus />
                                    Tambah User
                                </Button>
                            </Guard>
                        }
                    />

                    <section aria-label="Daftar user" className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
                        <UserToolbar
                            tab={filters.tab}
                            counts={counts}
                            query={filters.query}
                            role={filters.role}
                            roles={roles}
                            onTabChange={filters.setTab}
                            onQueryChange={filters.setQuery}
                            onRoleChange={filters.setRole}
                        />

                        {/* Tabel diredupkan selama data halaman/filter berikutnya dimuat */}
                        <div aria-busy={filters.loading} className={cn('transition-opacity', filters.loading && 'opacity-60')}>
                            {users.data.length > 0 ? (
                                <UserTable
                                    users={users.data}
                                    roles={roles}
                                    currentUserId={currentUserId}
                                    onEdit={editDialog.open}
                                    onAction={confirmAction}
                                    onShowActivity={activityDialog.open}
                                />
                            ) : hasNoUsers ? (
                                <EmptyState title="Belum ada user" description="Tambahkan user pertama dengan tombol Tambah User." />
                            ) : (
                                <EmptyState
                                    title="Tidak ada user yang cocok"
                                    description="Coba kata kunci lain atau ubah filter role."
                                    action={filters.isFiltered ? { label: 'Reset filter', onClick: filters.resetFilters } : undefined}
                                />
                            )}
                        </div>

                        <ListPagination page={users} noun="user" onPageChange={filters.setPage} disabled={filters.loading} />
                    </section>
                </div>
            </div>

            <CreateUserDialog
                key={`create-${createDialog.key}`}
                roles={roles}
                open={createDialog.isOpen}
                onOpenChange={createDialog.onOpenChange}
                onSubmit={createUser}
            />
            {editDialog.data && (
                <EditUserDialog
                    key={`edit-${editDialog.key}`}
                    user={editDialog.data}
                    roles={roles}
                    open={editDialog.isOpen}
                    onOpenChange={editDialog.onOpenChange}
                    onSubmit={(values, helpers) => editDialog.data && updateUser(editDialog.data, values, helpers)}
                />
            )}
            <ConfirmDialog
                title={confirmConfig?.title ?? ''}
                description={confirming && confirmConfig ? confirmConfig.description(confirming.user) : ''}
                confirmLabel={confirmConfig?.label ?? ''}
                destructive={confirmConfig?.destructive}
                open={confirmDialog.isOpen}
                onOpenChange={confirmDialog.onOpenChange}
                loading={pending}
                onConfirm={() => confirming && confirmConfig?.run(confirming.user)}
            />
            <ActivityLogSheet
                title={activityDialog.data?.name ?? ''}
                description={activityDialog.data?.email}
                url={activityDialog.data ? route('users.activity-logs.index', activityDialog.data.id) : null}
                open={activityDialog.isOpen}
                onOpenChange={activityDialog.onOpenChange}
            />
        </AppMainLayout>
    );
}
