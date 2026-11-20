import { Truck } from 'lucide-react';

import { ListCell, ListRow, ListTable } from '@/components/list-table';
import { PhotoAvatar } from '@/components/photo-avatar';
import { RelativeDate } from '@/components/relative-date';
import { TableRowActions } from '@/components/table-row-actions';
import type { Vehicle } from '@/types/vehicle';

type VehicleTableProps = {
    vehicles: Vehicle[];
    onEdit: (vehicle: Vehicle) => void;
    onDelete: (vehicle: Vehicle) => void;
    onPreviewPhoto: (vehicle: Vehicle) => void;
};

const COLUMNS = [{ label: 'Kendaraan' }, { label: 'Dibuat' }, { label: 'Aksi', className: 'text-right' }];

export function VehicleTable({ vehicles, onEdit, onDelete, onPreviewPhoto }: VehicleTableProps) {
    return (
        <ListTable columns={COLUMNS} minWidth={600}>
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
                    <ListCell>
                        <RelativeDate value={vehicle.created_at} />
                    </ListCell>
                    <ListCell>
                        <TableRowActions label={vehicle.plate_number} onEdit={() => onEdit(vehicle)} onDelete={() => onDelete(vehicle)} />
                    </ListCell>
                </ListRow>
            ))}
        </ListTable>
    );
}
