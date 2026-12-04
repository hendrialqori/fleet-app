import { MapPin } from 'lucide-react';
import { memo } from 'react';

import { ListCell, ListRow, ListTable } from '@/components/list-table';
import { RelativeDate } from '@/components/relative-date';
import { TableRowActions } from '@/components/table-row-actions';
import { usePermission } from '@/hooks/use-permission';
import type { Location } from '@/types/location';

type LocationTableProps = {
    locations: Location[];
    onEdit: (location: Location) => void;
    onDelete: (location: Location) => void;
};

const COLUMNS = [{ label: 'Lokasi' }, { label: 'Kendaraan' }, { label: 'Dibuat' }, { label: 'Aksi', className: 'text-right' }];

// Di-memo: tidak render ulang saat input pencarian diketik atau dialog di halaman dibuka/ditutup;
// callback dari halaman harus stabil (mis. `dialog.open` dari useDialogState atau useCallback).
export const LocationTable = memo(function LocationTable({ locations, onEdit, onDelete }: LocationTableProps) {
    // Aksi tanpa permission tidak ditampilkan (guard mengembalikan undefined)
    const { guard } = usePermission();

    return (
        <ListTable columns={COLUMNS} minWidth={640}>
            {locations.map((location) => (
                <ListRow key={location.id}>
                    <ListCell>
                        <div className="flex items-center gap-3">
                            <span className="bg-muted text-muted-foreground flex size-10 shrink-0 items-center justify-center rounded-md">
                                <MapPin className="size-4" aria-hidden />
                            </span>
                            <div className="min-w-0">
                                <p>{location.name}</p>
                                <p className="text-muted-foreground line-clamp-2">{location.address ?? '-'}</p>
                            </div>
                        </div>
                    </ListCell>
                    <ListCell className="whitespace-nowrap">{location.vehicles_count} kendaraan</ListCell>
                    <ListCell>
                        <RelativeDate value={location.created_at} />
                    </ListCell>
                    <ListCell>
                        <TableRowActions
                            label={location.name}
                            onEdit={guard('locations:update', () => onEdit(location))}
                            onDelete={guard('locations:delete', () => onDelete(location))}
                        />
                    </ListCell>
                </ListRow>
            ))}
        </ListTable>
    );
});
