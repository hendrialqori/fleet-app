import { EllipsisVertical, Pencil, Trash } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';

export type TableRowAction = {
    label: string;
    icon: React.ReactNode;
    // undefined = aksi disembunyikan, contoh hasil guard() untuk user tanpa permission
    onSelect: (() => void) | undefined;
};

type TableRowActionsProps = {
    // Nama baris untuk aria-label, contoh nama user atau nomor polisi
    label: string;
    // Tanpa onEdit, tombol pensil tidak ditampilkan (mis. user tanpa permission update)
    onEdit?: () => void;
    // Aksi tambahan di atas "Hapus", contoh Verifikasi / Nonaktifkan
    actions?: TableRowAction[];
    // Tanpa onDelete, menu "Hapus" tidak ditampilkan (mis. user tanpa permission delete)
    onDelete?: () => void;
};

/**
 * Aksi di kolom terakhir tabel list: tombol Ubah (pensil) dan menu titik tiga berisi aksi lain + Hapus.
 * Aksi yang tidak diberikan disembunyikan; tanpa aksi sama sekali, kolom dibiarkan kosong.
 */
export function TableRowActions({ label, onEdit, actions: allActions = [], onDelete }: TableRowActionsProps) {
    const actions = allActions.filter((action) => action.onSelect !== undefined);
    const hasMenu = actions.length > 0 || onDelete !== undefined;

    if (!onEdit && !hasMenu) return null;

    return (
        <div className="flex items-center justify-end gap-1">
            {onEdit && (
                <Button type="button" variant="ghost" size="icon" aria-label={`Ubah ${label}`} onClick={onEdit}>
                    <Pencil />
                </Button>
            )}
            {hasMenu && (
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button type="button" variant="ghost" size="icon" aria-label={`Aksi lain untuk ${label}`}>
                            <EllipsisVertical />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="min-w-40">
                        {actions.map((action) => (
                            <DropdownMenuItem key={action.label} onSelect={action.onSelect}>
                                {action.icon}
                                {action.label}
                            </DropdownMenuItem>
                        ))}
                        {actions.length > 0 && onDelete && <DropdownMenuSeparator />}
                        {onDelete && (
                            <DropdownMenuItem variant="destructive" onSelect={onDelete}>
                                <Trash />
                                Hapus
                            </DropdownMenuItem>
                        )}
                    </DropdownMenuContent>
                </DropdownMenu>
            )}
        </div>
    );
}
