import { Download, Eye, FileText } from 'lucide-react';
import { memo } from 'react';

import { ListCell, ListRow, ListTable } from '@/components/list-table';
import { RelativeDate } from '@/components/relative-date';
import { TableRowActions } from '@/components/table-row-actions';
import { usePermission } from '@/hooks/use-permission';
import { formatTanggal, type FindingReport } from './types';

type ReportTableProps = {
    reports: FindingReport[];
    onPreview: (report: FindingReport) => void;
    onDelete: (report: FindingReport) => void;
};

const COLUMNS = [{ label: 'Laporan' }, { label: 'Dibuat' }, { label: 'Aksi', className: 'text-right' }];

// Unduh file PDF dari server lewat link sementara (atribut download memakai nama file tanpa penanda unik)
const download = (report: FindingReport) => {
    const link = document.createElement('a');
    link.href = report.file_url;
    link.download = report.file_name;
    link.click();
};

// Di-memo: tidak render ulang saat input pencarian diketik atau dialog di halaman dibuka/ditutup;
// callback dari halaman harus stabil (mis. `dialog.open` dari useDialogState atau useCallback).
export const ReportTable = memo(function ReportTable({ reports, onPreview, onDelete }: ReportTableProps) {
    // Aksi tanpa permission tidak ditampilkan (guard mengembalikan undefined)
    const { guard } = usePermission();

    return (
        <ListTable columns={COLUMNS} minWidth={640}>
            {reports.map((report) => (
                <ListRow key={report.id}>
                    <ListCell>
                        <button
                            type="button"
                            onClick={() => onPreview(report)}
                            className="group focus-visible:ring-ring/50 flex items-center gap-3 rounded-md text-left outline-none focus-visible:ring-2"
                            aria-label={`Lihat ${report.file_name}`}
                        >
                            <span aria-hidden className="flex size-10 shrink-0 items-center justify-center rounded-md bg-[#FDECEC] text-[#9B1C1C]">
                                <FileText className="size-5" />
                            </span>
                            <span className="min-w-0">
                                <span className="block truncate group-hover:underline">{report.file_name}</span>
                                <span className="text-muted-foreground block">
                                    {report.period ? `Periode ${formatTanggal(report.period)}` : 'Periode tidak diketahui'}
                                </span>
                            </span>
                        </button>
                    </ListCell>
                    <ListCell>
                        <RelativeDate value={report.created_at} />
                    </ListCell>
                    <ListCell>
                        <TableRowActions
                            label={report.file_name}
                            actions={[
                                { label: 'Lihat', icon: <Eye />, onSelect: () => onPreview(report) },
                                { label: 'Unduh', icon: <Download />, onSelect: guard('finding-reports:export', () => download(report)) },
                            ]}
                            onDelete={guard('finding-reports:delete', () => onDelete(report))}
                        />
                    </ListCell>
                </ListRow>
            ))}
        </ListTable>
    );
});
