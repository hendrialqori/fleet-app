import { memo, useEffect } from 'react';

import { getPushSound, playPushSound } from '@/lib/push-sound';

/**
 * Memutar suara notifikasi pilihan user saat public/sw.js menerima push dan mengirim pesan ke tab ini.
 * Tidak menampilkan apa pun; dipasang sekali di AppMainLayout.
 */
export const PushSoundPlayer = memo(function PushSoundPlayer() {
    useEffect(() => {
        if (typeof navigator === 'undefined' || !('serviceWorker' in navigator)) return;

        const onMessage = (event: MessageEvent) => {
            if (event.data?.type === 'push-received') getPushSound().then(playPushSound);
        };

        navigator.serviceWorker.addEventListener('message', onMessage);
        navigator.serviceWorker.startMessages();

        return () => navigator.serviceWorker.removeEventListener('message', onMessage);
    }, []);

    return null;
});
