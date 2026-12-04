import { Truck } from 'lucide-react';
import { memo } from 'react';

import { ListCell, ListRow, ListTable } from '@/components/list-table';
import { PhotoAvatar } from '@/components/photo-avatar';
import { RelativeDate } from '@/components/relative-date';
import { TableRowActions } from '@/components/table-row-actions';
import { usePermission } from '@/hooks/use-permission';
import type { Vehicle } from '@/types/vehicle';

type VehicleTableProps = {
    vehicles: Vehicle[];
    onEdit: (vehicle: Vehicle) => void;
    onDelete: (vehicle: Vehicle) => void;
    onPreviewPhoto: (vehicle: Vehicle) => void;
};

const COLUMNS = [{ label: 'Kendaraan' }, { label: 'Lokasi' }, { label: 'Dibuat' }, { label: 'Aksi', className: 'text-right' }];

// Di-memo: tidak render ulang saat input pencarian diketik atau dialog di halaman dibuka/ditutup;
// callback dari halaman harus stabil (mis. `dialog.open` dari useDialogState atau useCallback).
export const VehicleTable = memo(function VehicleTable({ vehicles, onEdit, onDelete, onPreviewPhoto }: VehicleTableProps) {
    // Aksi tanpa permission tidak ditampilkan (guard mengembalikan undefined)
    const { guard } = usePermission();

    return (
        <ListTable columns={COLUMNS} minWidth={760}>
            {vehicles.map((vehicle) => (
                <ListRow key={vehicle.id}>
                    <ListCell>
                        <div className="flex items-center gap-3">
                            <PhotoAvatar
                                src={vehicle.photo_url}
                                alt={`foto ${vehicle.plate_number}`}
                                fallback={<Truck className="size-1/2" />}
                                onPreview={() => onPreviewPhoto(vehicle)}
                            />
                            <div className="min-w-0">
                                <p className="whitespace-nowrap">{vehicle.plate_number}</p>
                                <p className="text-muted-foreground truncate">{vehicle.brand_model}</p>
                            </div>
                        </div>
                    </ListCell>
                    <ListCell>{vehicle.location_name ?? <span className="text-muted-foreground">-</span>}</ListCell>
                    <ListCell>
                        <RelativeDate value={vehicle.created_at} />
                    </ListCell>
                    <ListCell>
                        <TableRowActions
                            label={vehicle.plate_number}
                            onEdit={guard('vehicles:update', () => onEdit(vehicle))}
                            onDelete={guard('vehicles:delete', () => onDelete(vehicle))}
                        />
                    </ListCell>
                </ListRow>
            ))}
        </ListTable>
    );
});
