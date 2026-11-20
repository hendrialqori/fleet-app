import { router, usePage } from '@inertiajs/react';
import { ChevronRight, Plus } from 'lucide-react';
import { useState } from 'react';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import { useDialogState } from '@/hooks/use-dialog-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import type { SharedData } from '@/types';
import type { Role, SubmitHelpers, User } from '@/types/rbac';
import { CreateUserDialog } from './components/create-user-dialog';
import { EditUserDialog } from './components/edit-user-dialog';
import { EmptyState } from './components/empty-state';
import type { UserAction } from './components/user-row';
import { UserTable } from './components/user-table';
import { UserToolbar } from './components/user-toolbar';
import { useUserFilters } from './hooks/use-user-filters';
import type { UserFormValues } from './schema/user';

type PageProps = {
    users: User[];
    roles: Role[];
};

// Bentuk body request sesuai App\Http\Requests\Rbac\UserRequest
const toPayload = ({ name, email, password, roleIds }: UserFormValues) => ({
    name,
    email,
    password: password ?? '',
    role_ids: roleIds,
});

// preserveState agar filter tabel tidak hilang setelah data dimuat ulang
const submitOptions = ({ close, setErrors }: SubmitHelpers) => ({
    preserveScroll: true,
    preserveState: true,
    onSuccess: close,
    onError: setErrors,
});

export default function Page({ users, roles }: PageProps) {
    const page = usePage<SharedData>();
    const currentUserId = page.props.auth?.user?.id ?? null;

    const createDialog = useDialogState<null>();
    const editDialog = useDialogState<User>();
    const confirmDialog = useDialogState<{ action: UserAction; user: User }>();
    const [pending, setPending] = useState(false);

    const filters = useUserFilters(users, roles);

    const createUser = (values: UserFormValues, helpers: SubmitHelpers) =>
        router.post(route('users.store'), toPayload(values), submitOptions(helpers));

    const updateUser = (user: User, values: UserFormValues, helpers: SubmitHelpers) =>
        router.put(route('users.update', user.id), toPayload(values), submitOptions(helpers));

    const confirmAction = (action: UserAction, user: User) => confirmDialog.open({ action, user });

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
            {/* Latar abu-abu selebar area konten (layout memberi margin mx-5) */}
            <div className="-mx-5 min-h-full bg-[#F7F7F8] px-5 py-6 sm:px-8">
                <div className="flex flex-col gap-6">
                    <header className="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <nav aria-label="Breadcrumb">
                                <ol className="text-muted-foreground flex items-center gap-1.5 text-xs">
                                    <li>Hak Akses</li>
                                    <li aria-hidden>
                                        <ChevronRight className="size-3.5" />
                                    </li>
                                    <li aria-current="page" className="text-foreground">
                                        User
                                    </li>
                                </ol>
                            </nav>
                            {/* Gaya heading & deskripsi sama dengan CardTitle / CardDescription */}
                            <h1 className="font-heading mt-2 text-base font-medium">User</h1>
                            <p className="text-muted-foreground text-sm">Kelola akun pengguna aplikasi beserta role-nya</p>
                        </div>
                        <Button type="button" onClick={() => createDialog.open(null)}>
                            <Plus />
                            Tambah User
                        </Button>
                    </header>

                    <section aria-label="Daftar user" className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
                        <UserToolbar
                            tab={filters.tab}
                            counts={filters.counts}
                            query={filters.query}
                            role={filters.role}
                            roles={roles}
                            onTabChange={filters.setTab}
                            onQueryChange={filters.setQuery}
                            onRoleChange={filters.setRole}
                        />

                        {filters.rows.length > 0 ? (
                            <UserTable
                                users={filters.rows}
                                roles={roles}
                                currentUserId={currentUserId}
                                onEdit={editDialog.open}
                                onAction={confirmAction}
                            />
                        ) : users.length === 0 ? (
                            <EmptyState title="Belum ada user" description="Tambahkan user pertama dengan tombol Tambah User." />
                        ) : (
                            <EmptyState
                                title="Tidak ada user yang cocok"
                                description="Coba kata kunci lain atau ubah filter role."
                                action={filters.isFiltered ? { label: 'Reset filter', onClick: filters.resetFilters } : undefined}
                            />
                        )}

                        <footer className="text-muted-foreground border-t border-[#F0F0F2] px-5 py-3 text-sm">
                            Menampilkan {filters.rows.length} dari {users.length} user
                        </footer>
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
        </AppMainLayout>
    );
}
