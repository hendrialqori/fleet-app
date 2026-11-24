import { router, usePage, usePoll } from '@inertiajs/react';
import { useEffect } from 'react';

import type { SharedData } from '@/types';
import type { AppNotification } from '@/types/notification';
import { NotificationMenu } from './notification-menu';

// Cadangan untuk user tanpa notifikasi browser: muat ulang lonceng berkala (diperlambat browser saat tab tidak aktif)
const POLL_INTERVAL = 30_000;

const reloadNotifications = () => router.reload({ only: ['notifications'] });

/**
 * Menu lonceng dengan data dari server (shared prop `notifications`). Dimuat ulang saat push masuk
 * (pesan dari public/sw.js, ±2-5 detik setelah kejadian) dan setiap 30 detik.
 */
export function NotificationBell() {
    const feed = usePage<SharedData>().props.notifications;

    usePoll(POLL_INTERVAL, { only: ['notifications'] });

    useEffect(() => {
        if (!('serviceWorker' in navigator)) return;

        const onMessage = (event: MessageEvent) => {
            if (event.data?.type === 'push-received') reloadNotifications();
        };

        navigator.serviceWorker.addEventListener('message', onMessage);
        return () => navigator.serviceWorker.removeEventListener('message', onMessage);
    }, []);

    if (!feed) return null;

    // Server menandai dibaca lalu mengarahkan ke halaman tujuan notifikasi
    const open = (notification: AppNotification) => router.post(route('notifications.read', notification.id));

    const markAllRead = () =>
        router.post(route('notifications.read-all'), {}, { preserveScroll: true, preserveState: true, only: ['notifications'] });

    return <NotificationMenu notifications={feed.items} unreadCount={feed.unread_count} onSelect={open} onMarkAllRead={markAllRead} />;
}
