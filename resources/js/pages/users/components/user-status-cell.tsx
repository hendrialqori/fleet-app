import { StatusBadge } from '@/components/status-badge';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { formatLongDateTime, formatRelative } from '@/lib/format';
import type { User } from '@/types/rbac';

// Status aktif/belum aktif; user diaktifkan manual oleh admin lewat menu aksi "Verifikasi"
export function UserStatusCell({ user }: { user: User }) {
    if (!user.email_verified_at) {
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
                        Diverifikasi {formatRelative(user.email_verified_at).toLowerCase()}
                    </span>
                </TooltipTrigger>
                <TooltipContent>{formatLongDateTime(user.email_verified_at)}</TooltipContent>
            </Tooltip>
        </div>
    );
}
