import type { Role, User } from '@/types/rbac';
import { UserRow, type UserAction } from './user-row';

type UserTableProps = {
    users: User[];
    roles: Role[];
    currentUserId: number | null;
    onEdit: (user: User) => void;
    onAction: (action: UserAction, user: User) => void;
};

const COLUMNS = [{ label: 'Pengguna' }, { label: 'Role' }, { label: 'Status' }, { label: 'Dibuat' }, { label: 'Aksi', className: 'text-right' }];

// Tabel bisa digulir horizontal di dalam kartu pada layar sempit
export function UserTable({ users, roles, currentUserId, onEdit, onAction }: UserTableProps) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full min-w-[860px] border-collapse text-left">
                <thead className="bg-[#FAFAFB]">
                    <tr>
                        {COLUMNS.map((column) => (
                            <th
                                key={column.label}
                                scope="col"
                                className={`text-muted-foreground px-5 py-3 text-xs font-semibold tracking-wide uppercase ${column.className ?? ''}`}
                            >
                                {column.label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {users.map((user) => (
                        <UserRow
                            key={user.id}
                            user={user}
                            roles={roles}
                            isCurrentUser={user.id === currentUserId}
                            onEdit={onEdit}
                            onAction={onAction}
                        />
                    ))}
                </tbody>
            </table>
        </div>
    );
}
