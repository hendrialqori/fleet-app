import { StatusBadge } from '@/components/status-badge';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { formatLongDateTime, formatRelative } from '@/lib/format';

type VerificationStatusProps = {
    // ISO datetime saat diaktifkan; null = belum aktif
    verifiedAt: string | null;
    // Kata kerja di bawah badge, contoh "Diverifikasi" atau "Diaktifkan"
    verb?: string;
};

// Status akun aktif/belum aktif; untuk akun aktif tampil waktu aktivasi relatif dengan tooltip tanggal lengkap
export function VerificationStatus({ verifiedAt, verb = 'Diverifikasi' }: VerificationStatusProps) {
    if (!verifiedAt) {
        return <StatusBadge tone="warning">Belum aktif</StatusBadge>;
    }

    return (
        <div className="flex flex-col items-start gap-1">
            <StatusBadge tone="success">Aktif</StatusBadge>
            <Tooltip>
                <TooltipTrigger asChild>
                    {/* tabIndex agar tooltip juga bisa dibuka lewat keyboard */}
                    <span
                        tabIndex={0}
                        className="text-muted-foreground focus-visible:ring-ring/50 cursor-default rounded-sm text-xs outline-none focus-visible:ring-2"
                    >
                        {verb} {formatRelative(verifiedAt).toLowerCase()}
                    </span>
                </TooltipTrigger>
                <TooltipContent>{formatLongDateTime(verifiedAt)}</TooltipContent>
            </Tooltip>
        </div>
    );
}
