import { BadgeCheck, BadgeX, EllipsisVertical, Pencil, Trash } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { formatDateTime, formatRelative } from '@/lib/format';
import type { Role, User } from '@/types/rbac';
import { UserAvatar } from './user-avatar';
import { UserStatusCell } from './user-status-cell';

// Aksi baris yang butuh konfirmasi sebelum request dikirim
export type UserAction = 'verify' | 'deactivate' | 'delete';

type UserRowProps = {
    user: User;
    roles: Role[];
    isCurrentUser: boolean;
    onEdit: (user: User) => void;
    onAction: (action: UserAction, user: User) => void;
};

const cellClass = 'px-5 py-3.5 align-middle';

export function UserRow({ user, roles, isCurrentUser, onEdit, onAction }: UserRowProps) {
    const userRoles = roles.filter((role) => user.role_ids.includes(role.id));

    return (
        <tr className="border-t border-[#F0F0F2] text-sm transition-colors duration-150 hover:bg-[#FAFAFB]">
            <td className={cellClass}>
                <div className="flex items-center gap-3">
                    <UserAvatar name={user.name} />
                    <div className="min-w-0">
                        <div className="flex items-center gap-2">
                            <span className="truncate">{user.name}</span>
                            {isCurrentUser && (
                                <Badge variant="outline" className="text-muted-foreground font-normal">
                                    Anda
                                </Badge>
                            )}
                        </div>
                        <p className="text-muted-foreground truncate">{user.email}</p>
                    </div>
                </div>
            </td>
            <td className={cellClass}>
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
            </td>
            <td className={cellClass}>
                <UserStatusCell user={user} />
            </td>
            <td className={`${cellClass} whitespace-nowrap`}>
                {user.created_at ? (
                    <>
                        <p>{formatRelative(user.created_at)}</p>
                        <p className="text-muted-foreground text-xs">{formatDateTime(user.created_at)}</p>
                    </>
                ) : (
                    <span className="text-muted-foreground">-</span>
                )}
            </td>
            <td className={`${cellClass} text-right`}>
                <div className="flex items-center justify-end gap-1">
                    <Button type="button" variant="ghost" size="icon" aria-label={`Ubah ${user.name}`} onClick={() => onEdit(user)}>
                        <Pencil />
                    </Button>
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button type="button" variant="ghost" size="icon" aria-label={`Aksi lain untuk ${user.name}`}>
                                <EllipsisVertical />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="min-w-40">
                            {user.email_verified_at ? (
                                <DropdownMenuItem onSelect={() => onAction('deactivate', user)}>
                                    <BadgeX />
                                    Nonaktifkan
                                </DropdownMenuItem>
                            ) : (
                                <DropdownMenuItem onSelect={() => onAction('verify', user)}>
                                    <BadgeCheck />
                                    Verifikasi
                                </DropdownMenuItem>
                            )}
                            <DropdownMenuSeparator />
                            <DropdownMenuItem variant="destructive" onSelect={() => onAction('delete', user)}>
                                <Trash />
                                Hapus
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </td>
        </tr>
    );
}
