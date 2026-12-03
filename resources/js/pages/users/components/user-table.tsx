import { BadgeCheck, BadgeX, History } from 'lucide-react';
import { memo } from 'react';

import { ListCell, ListRow, ListTable } from '@/components/list-table';
import { RelativeDate } from '@/components/relative-date';
import { TableRowActions } from '@/components/table-row-actions';
import { Badge } from '@/components/ui/badge';
import { VerificationStatus } from '@/components/verification-status';
import { usePermission } from '@/hooks/use-permission';
import type { Role, User } from '@/types/rbac';
import { UserAvatar } from './user-avatar';

// Aksi baris yang butuh konfirmasi sebelum request dikirim
export type UserAction = 'verify' | 'deactivate' | 'delete';

type UserTableProps = {
    users: User[];
    roles: Role[];
    currentUserId: number | null;
    onEdit: (user: User) => void;
    onAction: (action: UserAction, user: User) => void;
    onShowActivity: (user: User) => void;
};

const COLUMNS = [{ label: 'Pengguna' }, { label: 'Role' }, { label: 'Status' }, { label: 'Dibuat' }, { label: 'Aksi', className: 'text-right' }];

// Di-memo: tidak render ulang saat input pencarian diketik atau dialog di halaman dibuka/ditutup;
// callback dari halaman harus stabil (mis. `dialog.open` dari useDialogState atau useCallback).
export const UserTable = memo(function UserTable({ users, roles, currentUserId, onEdit, onAction, onShowActivity }: UserTableProps) {
    // Aksi tanpa permission tidak ditampilkan (guard mengembalikan undefined)
    const { guard } = usePermission();

    return (
        <ListTable columns={COLUMNS}>
            {users.map((user) => {
                const userRoles = roles.filter((role) => user.role_ids.includes(role.id));

                return (
                    <ListRow key={user.id}>
                        <ListCell>
                            <div className="flex items-center gap-3">
                                <UserAvatar name={user.name} />
                                <div className="min-w-0">
                                    <div className="flex items-center gap-2">
                                        <span className="truncate">{user.name}</span>
                                        {user.id === currentUserId && (
                                            <Badge variant="outline" className="text-muted-foreground font-normal">
                                                Anda
                                            </Badge>
                                        )}
                                    </div>
                                    <p className="text-muted-foreground truncate">{user.email}</p>
                                </div>
                            </div>
                        </ListCell>
                        <ListCell>
                            <div className="flex flex-wrap gap-1">
                                {userRoles.length > 0 ? (
                                    userRoles.map((role) => (
                                        <Badge key={role.id} variant="secondary">
                                            {role.name}
                                        </Badge>
                                    ))
                                ) : (
                                    <span className="text-muted-foreground">-</span>
                                )}
                            </div>
                        </ListCell>
                        <ListCell>
                            <VerificationStatus verifiedAt={user.email_verified_at} />
                        </ListCell>
                        <ListCell>
                            <RelativeDate value={user.created_at} />
                        </ListCell>
                        <ListCell>
                            <TableRowActions
                                label={user.name}
                                onEdit={guard('users:update', () => onEdit(user))}
                                // Verifikasi untuk user belum aktif, Nonaktifkan untuk user yang sudah aktif
                                actions={[
                                    {
                                        label: 'Log aktivitas',
                                        icon: <History />,
                                        onSelect: guard('users:logs', () => onShowActivity(user)),
                                    },
                                    user.email_verified_at
                                        ? {
                                              label: 'Nonaktifkan',
                                              icon: <BadgeX />,
                                              onSelect: guard('users:update', () => onAction('deactivate', user)),
                                          }
                                        : {
                                              label: 'Verifikasi',
                                              icon: <BadgeCheck />,
                                              onSelect: guard('users:update', () => onAction('verify', user)),
                                          },
                                ]}
                                onDelete={guard('users:delete', () => onAction('delete', user))}
                            />
                        </ListCell>
                    </ListRow>
                );
            })}
        </ListTable>
    );
});
