import { parseISO } from 'date-fns';
import { History, Truck, UserRound } from 'lucide-react';

import { ActivityActionBadge } from '@/components/activity-action-badge';
import { formatDateTime, formatRelative } from '@/lib/format';
import type { DashboardList, RecentActivity } from '@/types/dashboard';
import { DashboardPanel, IconChip, PanelEmpty } from './dashboard-panel';

// 10 aktivitas terbaru semua user & driver; hanya dikirim untuk super admin
export function RecentActivityList({ activities }: { activities: DashboardList<RecentActivity> }) {
    return (
        <DashboardPanel
            title="Aktivitas terbaru"
            icon={History}
            tone="indigo"
            description="Aktivitas terakhir user dan driver"
            footer={activities.total > 0 ? `Menampilkan ${activities.data.length} dari ${activities.total} aktivitas` : undefined}
        >
            {activities.data.length === 0 ? (
                <PanelEmpty>Belum ada aktivitas.</PanelEmpty>
            ) : (
                <ul className="divide-y divide-[#F0F0F2]">
                    {activities.data.map((activity) => {
                        const date = parseISO(activity.created_at);
                        const isDriver = activity.actor_type === 'driver';

                        return (
                            <li key={activity.id} className="flex items-start gap-3 px-5 py-3">
                                <IconChip icon={isDriver ? Truck : UserRound} tone={isDriver ? 'orange' : 'blue'} size="sm" />
                                <div className="min-w-0 flex-1 space-y-1">
                                    <p className="text-sm leading-relaxed">{activity.description}</p>
                                    <div className="text-muted-foreground flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                                        <ActivityActionBadge action={activity.action} />
                                        <span>{isDriver ? 'Driver' : 'User'}</span>
                                        <span aria-hidden>·</span>
                                        <time dateTime={activity.created_at} title={formatDateTime(date)}>
                                            {formatRelative(date)}
                                        </time>
                                    </div>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}
        </DashboardPanel>
    );
}
