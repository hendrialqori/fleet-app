import { BadgeCheck, BadgeX, History } from 'lucide-react';
import { memo } from 'react';

import { ListCell, ListRow, ListTable } from '@/components/list-table';
import { PhotoAvatar } from '@/components/photo-avatar';
import { RelativeDate } from '@/components/relative-date';
import { TableRowActions } from '@/components/table-row-actions';
import { Badge } from '@/components/ui/badge';
import { VerificationStatus } from '@/components/verification-status';
import { usePermission } from '@/hooks/use-permission';
import { getInitials } from '@/lib/format';
import { driverPositionLabel, type Driver } from '@/types/driver';

// Aksi baris yang butuh konfirmasi sebelum request dikirim
export type DriverAction = 'verify' | 'deactivate' | 'delete';

type DriverTableProps = {
    drivers: Driver[];
    onEdit: (driver: Driver) => void;
    onAction: (action: DriverAction, driver: Driver) => void;
    onPreviewPhoto: (driver: Driver) => void;
    onShowActivity: (driver: Driver) => void;
};

const COLUMNS = [{ label: 'Pengemudi' }, { label: 'Jabatan' }, { label: 'Status' }, { label: 'Dibuat' }, { label: 'Aksi', className: 'text-right' }];

// Di-memo: tidak render ulang saat input pencarian diketik atau dialog di halaman dibuka/ditutup;
// callback dari halaman harus stabil (mis. `dialog.open` dari useDialogState atau useCallback).
export const DriverTable = memo(function DriverTable({ drivers, onEdit, onAction, onPreviewPhoto, onShowActivity }: DriverTableProps) {
    // Aksi tanpa permission tidak ditampilkan (guard mengembalikan undefined)
    const { guard } = usePermission();

    return (
        <ListTable columns={COLUMNS} minWidth={720}>
            {drivers.map((driver) => (
                <ListRow key={driver.id}>
                    <ListCell>
                        <div className="flex items-center gap-3">
                            <PhotoAvatar
                                src={driver.photo_url}
                                alt={`foto ${driver.fullname}`}
                                fallback={getInitials(driver.fullname)}
                                onPreview={() => onPreviewPhoto(driver)}
                            />
                            <div className="min-w-0">
                                <p className="truncate">{driver.fullname}</p>
                                <p className="text-muted-foreground truncate">{driver.username}</p>
                            </div>
                        </div>
                    </ListCell>
                    <ListCell>
                        <Badge variant={driver.position === 'supervisor-driver' ? 'default' : 'secondary'}>
                            {driverPositionLabel(driver.position)}
                        </Badge>
                    </ListCell>
                    <ListCell>
                        <VerificationStatus verifiedAt={driver.verified_at} verb="Diaktifkan" />
                    </ListCell>
                    <ListCell>
                        <RelativeDate value={driver.created_at} />
                    </ListCell>
                    <ListCell>
                        <TableRowActions
                            label={driver.fullname}
                            onEdit={guard('drivers:update', () => onEdit(driver))}
                            // Aktifkan untuk pengemudi belum aktif, Nonaktifkan untuk yang sudah aktif
                            actions={[
                                {
                                    label: 'Log aktivitas',
                                    icon: <History />,
                                    onSelect: guard('drivers:logs', () => onShowActivity(driver)),
                                },
                                driver.verified_at
                                    ? {
                                          label: 'Nonaktifkan',
                                          icon: <BadgeX />,
                                          onSelect: guard('drivers:update', () => onAction('deactivate', driver)),
                                      }
                                    : {
                                          label: 'Aktifkan',
                                          icon: <BadgeCheck />,
                                          onSelect: guard('drivers:update', () => onAction('verify', driver)),
                                      },
                            ]}
                            onDelete={guard('drivers:delete', () => onAction('delete', driver))}
                        />
                    </ListCell>
                </ListRow>
            ))}
        </ListTable>
    );
});
