// Notifikasi browser (Web Push) untuk user admin, tanpa React.
// Server: PushSubscriptionController (POST/DELETE route('push-subscriptions.*')), service worker: public/sw.js.

const SERVICE_WORKER_URL = '/sw.js';

export function isPushSupported(): boolean {
    return typeof window !== 'undefined' && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
}

/**
 * Langganan push browser ini, atau null bila belum berlangganan / service worker belum terpasang.
 */
export async function currentPushSubscription(): Promise<PushSubscription | null> {
    if (!isPushSupported()) return null;

    const registration = await navigator.serviceWorker.getRegistration(SERVICE_WORKER_URL);
    return (await registration?.pushManager.getSubscription()) ?? null;
}

/**
 * Minta izin, berlangganan dengan kunci publik VAPID, lalu simpan langganan di server.
 * Harus dipanggil dari klik user (browser menolak permintaan izin otomatis).
 */
export async function subscribePush(publicKey: string): Promise<PushSubscription> {
    const registration = await navigator.serviceWorker.register(SERVICE_WORKER_URL);
    await navigator.serviceWorker.ready;

    if ((await Notification.requestPermission()) !== 'granted') {
        throw new Error('permission-denied');
    }

    const subscription =
        (await registration.pushManager.getSubscription()) ??
        (await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: base64UrlToBytes(publicKey) }));

    await savePushSubscription(subscription);
    return subscription;
}

/**
 * Kirim ulang langganan yang sudah ada ke server (mis. setelah login), agar tercatat milik user yang login.
 */
export async function savePushSubscription(subscription: PushSubscription): Promise<void> {
    await send('POST', route('push-subscriptions.store'), subscription.toJSON());
}

/**
 * Hapus langganan di server lalu di browser. Dipanggil juga sebelum sign-out,
 * agar user berikutnya di browser yang sama tidak menerima notifikasi user ini.
 */
export async function unsubscribePush(): Promise<void> {
    const subscription = await currentPushSubscription();
    if (!subscription) return;

    try {
        await send('DELETE', route('push-subscriptions.destroy'), { endpoint: subscription.endpoint });
    } finally {
        await subscription.unsubscribe();
    }
}

export type PushTestResult = { sent: number; failed: number; expired: number };

/**
 * Kirim notifikasi uji ke semua perangkat user yang login (PushSubscriptionController@test).
 */
export async function sendTestPush(): Promise<PushTestResult> {
    const response = await send('POST', route('push-subscriptions.test'), {});
    return (await response.json()) as PushTestResult;
}

async function send(method: 'POST' | 'DELETE', url: string, body: unknown): Promise<Response> {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            // Token CSRF dari cookie XSRF-TOKEN yang dipasang Laravel
            'X-XSRF-TOKEN': readCookie('XSRF-TOKEN') ?? '',
        },
        body: JSON.stringify(body),
    });

    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    return response;
}

function readCookie(name: string): string | null {
    const match = document.cookie.split('; ').find((row) => row.startsWith(`${name}=`));
    return match ? decodeURIComponent(match.slice(name.length + 1)) : null;
}

function base64UrlToBytes(value: string): Uint8Array<ArrayBuffer> {
    const base64 = (value + '='.repeat((4 - (value.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(base64), (char) => char.charCodeAt(0));
}
