// Suara notifikasi browser, dipilih per browser di Pengaturan > Notifikasi.
// Browser tidak bisa memutar file suara dari notifikasi itu sendiri, jadi public/sw.js menyuruh tab aplikasi
// yang terbuka memutarnya (PushSoundPlayer). Tanpa tab terbuka, yang terdengar suara bawaan sistem.
//
// Pilihan disimpan di Cache Storage (bukan localStorage) agar service worker juga bisa membacanya;
// nama cache & kuncinya harus sama dengan SOUND_CACHE / SOUND_KEY di public/sw.js.

const SOUND_CACHE = 'fleet-push';
const SOUND_KEY = '/__push-sound';

export const PUSH_SOUNDS = [
    { value: 'discord', label: 'Discord', src: '/discord-notification.mp3' },
    { value: 'apple-pay', label: 'Apple Pay', src: '/apple-pay-sound-effect.mp3' },
    { value: 'system', label: 'Bawaan sistem', src: null },
] as const;

export type PushSound = (typeof PUSH_SOUNDS)[number]['value'];

export const DEFAULT_PUSH_SOUND: PushSound = 'discord';

const isPushSound = (value: string | undefined): value is PushSound => PUSH_SOUNDS.some((sound) => sound.value === value);

export async function getPushSound(): Promise<PushSound> {
    if (typeof caches === 'undefined') return DEFAULT_PUSH_SOUND;

    try {
        const value = await (await (await caches.open(SOUND_CACHE)).match(SOUND_KEY))?.text();
        return isPushSound(value) ? value : DEFAULT_PUSH_SOUND;
    } catch {
        return DEFAULT_PUSH_SOUND;
    }
}

export async function setPushSound(value: PushSound): Promise<void> {
    if (typeof caches === 'undefined') return;

    await (await caches.open(SOUND_CACHE)).put(SOUND_KEY, new Response(value));
}

/**
 * Putar suara pilihan; "Bawaan sistem" tidak memutar apa pun. Gagal diam-diam bila browser memblokir
 * pemutaran otomatis (mis. belum ada klik di halaman sejak dibuka).
 */
export function playPushSound(value: PushSound): void {
    const src = PUSH_SOUNDS.find((sound) => sound.value === value)?.src;
    if (!src) return;

    new Audio(src).play().catch(() => undefined);
}
