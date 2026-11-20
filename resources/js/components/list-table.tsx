import { cn } from '@/lib/utils';

export type ListColumn = {
    label: string;
    className?: string;
};

type ListTableProps = {
    columns: ListColumn[];
    // Lebar minimum tabel; di layar sempit tabel digulir horizontal di dalam kartu
    minWidth?: number;
    children: React.ReactNode;
};

/**
 * Tabel untuk halaman list (user, pengemudi, kendaraan, log aktivitas):
 * header huruf kapital abu-abu, baris dengan garis tipis dan efek hover.
 *
 * @example
 * <ListTable columns={[{ label: 'Nama' }, { label: 'Aksi', className: 'text-right' }]}>
 *     <ListRow><ListCell>Andi</ListCell><ListCell className="text-right">…</ListCell></ListRow>
 * </ListTable>
 */
export function ListTable({ columns, minWidth = 860, children }: ListTableProps) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full border-collapse text-left" style={{ minWidth }}>
                <thead className="bg-[#FAFAFB]">
                    <tr>
                        {columns.map((column) => (
                            <th
                                key={column.label}
                                scope="col"
                                className={cn(
                                    'text-muted-foreground px-5 py-3 text-xs font-semibold tracking-wide whitespace-nowrap uppercase',
                                    column.className,
                                )}
                            >
                                {column.label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>{children}</tbody>
            </table>
        </div>
    );
}

export function ListRow({ className, ...props }: React.ComponentProps<'tr'>) {
    return <tr className={cn('border-t border-[#F0F0F2] text-sm transition-colors duration-150 hover:bg-[#FAFAFB]', className)} {...props} />;
}

export function ListCell({ className, ...props }: React.ComponentProps<'td'>) {
    return <td className={cn('px-5 py-3.5 align-middle', className)} {...props} />;
}
