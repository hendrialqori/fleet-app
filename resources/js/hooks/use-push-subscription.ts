import { usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

import { currentPushSubscription, isPushSupported, savePushSubscription, subscribePush, unsubscribePush } from '@/lib/push';
import type { SharedData } from '@/types';

// unsupported: browser tidak mendukung / Web Push belum diatur di server; denied: izin diblokir user
export type PushStatus = 'unsupported' | 'loading' | 'denied' | 'on' | 'off';

/**
 * Status & aksi notifikasi browser ini untuk user yang login.
 * Saat dipasang, langganan yang sudah ada dikirim ulang ke server agar tercatat milik user ini.
 * `onChange` dipanggil setelah langganan di server berubah (mis. untuk memuat ulang daftar perangkat).
 */
export function usePushSubscription(onChange?: () => void) {
    const publicKey = usePage<SharedData>().props.push?.public_key ?? null;
    const [status, setStatus] = useState<PushStatus>('loading');
    const [endpoint, setEndpoint] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);

    // Simpan callback terbaru tanpa membuat efek di bawah berjalan ulang
    const onChangeRef = useRef(onChange);
    onChangeRef.current = onChange;

    useEffect(() => {
        if (!publicKey || !isPushSupported()) {
            setStatus('unsupported');
            return;
        }
        if (Notification.permission === 'denied') {
            setStatus('denied');
            return;
        }

        let active = true;
        currentPushSubscription()
            .then(async (subscription) => {
                if (subscription) {
                    await savePushSubscription(subscription);
                    onChangeRef.current?.();
                }
                if (!active) return;
                setEndpoint(subscription?.endpoint ?? null);
                setStatus(subscription ? 'on' : 'off');
            })
            .catch(() => active && setStatus('off'));

        return () => {
            active = false;
        };
    }, [publicKey]);

    const enable = useCallback(async () => {
        if (!publicKey) return;

        setStatus('loading');
        setError(null);
        try {
            const subscription = await subscribePush(publicKey);
            setEndpoint(subscription.endpoint);
            setStatus('on');
            onChangeRef.current?.();
        } catch (e) {
            if (Notification.permission === 'denied') {
                setStatus('denied');
            } else {
                setStatus('off');
                setError(
                    e instanceof Error && e.message === 'permission-denied' ? 'Izin notifikasi tidak diberikan.' : 'Gagal mengaktifkan notifikasi.',
                );
            }
        }
    }, [publicKey]);

    const disable = useCallback(async () => {
        setStatus('loading');
        setError(null);
        try {
            await unsubscribePush();
        } catch {
            setError('Gagal mematikan notifikasi.');
        }

        const subscription = await currentPushSubscription();
        setEndpoint(subscription?.endpoint ?? null);
        setStatus(subscription ? 'on' : 'off');
        onChangeRef.current?.();
    }, []);

    return { status, endpoint, error, enable, disable };
}
