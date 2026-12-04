import { BadgeCheck, BellRing, CheckCheck, CircleX, ClipboardList, FileText, ImageOff, Info, UserCheck, Wrench, type LucideIcon } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { formatDateTime, formatRelative } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { AppNotification, NotificationType } from '@/types/notification';

// Ikon & warna per jenis notifikasi (warna sama dengan panel dashboard yang sejenis)
const TYPE_STYLES: Record<NotificationType, { icon: LucideIcon; className: string }> = {
    driver_log_created: { icon: ClipboardList, className: 'bg-emerald-50 text-emerald-600' },
    driver_log_incomplete: { icon: ImageOff, className: 'bg-amber-50 text-amber-600' },
    driver_pending: { icon: UserCheck, className: 'bg-violet-50 text-violet-600' },
    finding_report: { icon: FileText, className: 'bg-blue-50 text-blue-600' },
    // Warna mengikuti status di halaman Pengajuan Service: menunggu approve (kuning), disetujui (hijau), ditolak (merah)
    service_request_created: { icon: Wrench, className: 'bg-amber-50 text-amber-600' },
    service_request_approved: { icon: BadgeCheck, className: 'bg-emerald-50 text-emerald-600' },
    service_request_rejected: { icon: CircleX, className: 'bg-red-50 text-red-600' },
    info: { icon: Info, className: 'bg-muted text-muted-foreground' },
};

type Filter = 'all' | 'unread';

type NotificationMenuProps = {
    notifications: AppNotification[];
    // Jumlah belum dibaca dari server (daftar hanya berisi notifikasi terbaru); default dihitung dari daftar
    unreadCount?: number;
    // Semua aksi opsional; tombolnya hanya tampil jika callback diberikan
    onSelect?: (notification: AppNotification) => void;
    onMarkAllRead?: () => void;
    onViewAll?: () => void;
};

/**
 * Tombol lonceng di header beserta daftar notifikasi dalam popover.
 * Hanya tampilan: data & aksi (tandai dibaca, buka halaman) diatur pemanggil lewat props.
 */
export function NotificationMenu({ notifications, unreadCount: unreadTotal, onSelect, onMarkAllRead, onViewAll }: NotificationMenuProps) {
    const [filter, setFilter] = useState<Filter>('all');
    const unreadCount = unreadTotal ?? notifications.filter((notification) => !notification.read).length;
    const rows = filter === 'unread' ? notifications.filter((notification) => !notification.read) : notifications;

    return (
        <Popover>
            <PopoverTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    className="relative"
                    aria-label={unreadCount > 0 ? `Notifikasi, ${unreadCount} belum dibaca` : 'Notifikasi'}
                >
                    <BellRing />
                    {unreadCount > 0 && (
                        <span className="bg-primary text-primary-foreground ring-background absolute -top-1.5 -right-1.5 flex h-5 min-w-5 items-center justify-center rounded-full px-1 text-[11px] font-semibold ring-2">
                            {unreadCount > 9 ? '9+' : unreadCount}
                        </span>
                    )}
                </Button>
            </PopoverTrigger>

            <PopoverContent align="end" sideOffset={8} className="w-[22rem] gap-0 overflow-hidden p-0 sm:w-96">
                <header className="flex items-center justify-between gap-3 px-4 pt-4 pb-2">
                    <div>
                        <h2 className="font-heading text-base font-semibold">Notifikasi</h2>
                        <p className="text-muted-foreground text-xs">
                            {unreadCount > 0 ? `${unreadCount} belum dibaca` : 'Semua notifikasi sudah dibaca'}
                        </p>
                    </div>
                    {onMarkAllRead && unreadCount > 0 && (
                        <Button type="button" variant="ghost" size="sm" className="text-primary hover:text-primary" onClick={onMarkAllRead}>
                            <CheckCheck />
                            Tandai dibaca
                        </Button>
                    )}
                </header>

                <Tabs value={filter} onValueChange={(value) => setFilter(value as Filter)} className="px-4">
                    <TabsList className="h-auto gap-5 rounded-none bg-transparent p-0">
                        {[
                            { value: 'all', label: 'Semua' },
                            { value: 'unread', label: 'Belum dibaca' },
                        ].map((tab) => (
                            <TabsTrigger
                                key={tab.value}
                                value={tab.value}
                                className="text-muted-foreground hover:text-foreground data-[state=active]:border-primary data-[state=active]:text-foreground h-auto flex-none rounded-none border-0 border-b-2 border-transparent px-0.5 pt-1 pb-2 font-normal data-[state=active]:bg-transparent data-[state=active]:shadow-none"
                            >
                                {tab.label}
                            </TabsTrigger>
                        ))}
                    </TabsList>
                </Tabs>

                <div className="max-h-96 overflow-y-auto border-t border-[#F0F0F2]">
                    {rows.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-6 py-10 text-center">
                            <span className="bg-muted text-muted-foreground flex size-10 items-center justify-center rounded-full">
                                <BellRing className="size-5" aria-hidden />
                            </span>
                            <p className="text-sm font-medium">{filter === 'unread' ? 'Tidak ada notifikasi baru' : 'Belum ada notifikasi'}</p>
                            <p className="text-muted-foreground text-xs">Notifikasi baru akan muncul di sini.</p>
                        </div>
                    ) : (
                        <ul className="divide-y divide-[#F0F0F2]">
                            {rows.map((notification) => (
                                <li key={notification.id}>
                                    <NotificationItem notification={notification} onSelect={onSelect} />
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                {onViewAll && (
                    <footer className="border-t border-[#F0F0F2] p-2">
                        <Button type="button" variant="ghost" size="sm" className="w-full" onClick={onViewAll}>
                            Lihat semua notifikasi
                        </Button>
                    </footer>
                )}
            </PopoverContent>
        </Popover>
    );
}

function NotificationItem({ notification, onSelect }: { notification: AppNotification; onSelect?: (notification: AppNotification) => void }) {
    // Jenis yang belum dikenal (mis. dari versi server yang lebih baru) tampil sebagai info
    const { icon: Icon, className } = TYPE_STYLES[notification.type] ?? TYPE_STYLES.info;

    const content = (
        <>
            <span aria-hidden className={cn('flex size-9 shrink-0 items-center justify-center rounded-lg', className)}>
                <Icon className="size-4" />
            </span>
            <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                <span className={cn('text-sm', notification.read ? 'text-muted-foreground' : 'text-foreground font-medium')}>
                    {notification.title}
                </span>
                {notification.description && <span className="text-muted-foreground line-clamp-2 text-xs">{notification.description}</span>}
                <span className="text-muted-foreground text-[11px]" title={formatDateTime(notification.created_at)}>
                    {formatRelative(notification.created_at)} &middot; {formatDateTime(notification.created_at).split(' ')[1]}
                </span>
            </span>
            {!notification.read && <span className="bg-primary mt-1.5 size-2 shrink-0 rounded-full" aria-label="Belum dibaca" />}
        </>
    );

    const rowClass = cn('flex w-full items-start gap-3 px-4 py-3 text-left', !notification.read && 'bg-primary/[0.03]');

    // Tanpa onSelect, item hanya ditampilkan (tidak bisa diklik)
    return onSelect ? (
        <button
            type="button"
            className={cn(rowClass, 'hover:bg-[#FAFAFB] focus-visible:bg-[#FAFAFB] focus-visible:outline-none')}
            onClick={() => onSelect(notification)}
        >
            {content}
        </button>
    ) : (
        <div className={rowClass}>{content}</div>
    );
}
