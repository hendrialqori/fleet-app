// Service worker admin app: hanya untuk notifikasi browser (Web Push), tanpa cache offline.
// Isi push dikirim App\Support\WebPush: { title, body, url, tag }.

// Pilihan suara notifikasi, ditulis halaman lewat resources/js/lib/push-sound.ts (nama harus sama)
const SOUND_CACHE = 'fleet-push';
const SOUND_KEY = '/__push-sound';
const DEFAULT_SOUND = 'discord';

// Versi baru langsung dipakai tanpa menunggu semua tab ditutup
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

async function chosenSound() {
    try {
        const response = await (await caches.open(SOUND_CACHE)).match(SOUND_KEY);
        return response ? await response.text() : DEFAULT_SOUND;
    } catch {
        return DEFAULT_SOUND;
    }
}

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch {
        data = { body: event.data ? event.data.text() : '' };
    }

    event.waitUntil(
        (async () => {
            // Notifikasi tidak bisa memutar file suara sendiri: satu tab aplikasi yang terbuka disuruh memutarnya
            // (PushSoundPlayer), dan notifikasinya dibuat senyap agar suara tidak dobel.
            // Tanpa tab terbuka, notifikasi memakai suara bawaan sistem.
            const sound = await chosenSound();
            const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
            const player =
                sound === 'system'
                    ? undefined
                    : (windows.find((client) => client.focused) ?? windows.find((client) => client.visibilityState === 'visible') ?? windows[0]);

            await self.registration.showNotification(data.title || 'Fleet App', {
                body: data.body || '',
                tag: data.tag,
                icon: '/logo.svg',
                silent: Boolean(player),
                data: { url: data.url || '/' },
            });

            player?.postMessage({ type: 'push-received', data });
        })(),
    );
});

// Klik notifikasi: pakai tab app yang sudah terbuka bila ada, kalau tidak buka tab baru
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = new URL(event.notification.data?.url || '/', self.location.origin).href;

    event.waitUntil(
        (async () => {
            const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
            const appWindow = windows.find((client) => new URL(client.url).origin === self.location.origin);
            if (appWindow) {
                await appWindow.focus();
                return appWindow.navigate(url);
            }
            return self.clients.openWindow(url);
        })(),
    );
});
