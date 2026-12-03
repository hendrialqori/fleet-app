import type { DriverLog } from '@/types/driver-log';
import { LOG_PHOTOS, type DriverLogPhotoField } from '../schema/driver-log';

// Label lengkap tiap foto, contoh "Odometer awal"
export const photoLabel = (key: DriverLogPhotoField) => LOG_PHOTOS.find((photo) => photo.key === key)?.label ?? key;

/**
 * Foto bukti di tabel, dikelompokkan per pasangan sesuai aturan kelengkapan (App\Models\DriverLog::missingPhotos()):
 * odometer awal & akhir selalu wajib; foto BBM dari 0 & nota BBM wajib berdua jika mengisi BBM.
 */
export const PHOTO_GROUPS: { label: string; keys: DriverLogPhotoField[] }[] = [
    { label: 'Odometer', keys: ['odometer_start', 'odometer_end'] },
    { label: 'BBM', keys: ['fuel_from_zero', 'fuel_receipt'] },
];

// Urutan galeri pratinjau mengikuti urutan di tabel
export const GALLERY_ORDER: DriverLogPhotoField[] = PHOTO_GROUPS.flatMap((group) => group.keys);

/**
 * present = sudah diunggah, missing = wajib tapi belum ada, not-needed = tidak perlu
 * (pasangan BBM kosong semua karena pengemudi tidak mengisi BBM).
 */
export type PhotoState = 'present' | 'missing' | 'not-needed';

export function photoState(log: DriverLog, key: DriverLogPhotoField): PhotoState {
    if (log.photos[key]) return 'present';

    const group = PHOTO_GROUPS.find((item) => item.keys.includes(key));
    const isFuel = group?.label === 'BBM';
    // Pasangan BBM hanya wajib jika salah satunya sudah diunggah
    const fuelStarted = (group?.keys ?? []).some((other) => log.photos[other]);

    return isFuel && !fuelStarted ? 'not-needed' : 'missing';
}

/** Foto yang sudah diunggah, urut seperti di tabel, untuk galeri pratinjau */
export const galleryPhotos = (log: DriverLog) =>
    GALLERY_ORDER.filter((key) => log.photos[key]).map((key) => ({ key, label: photoLabel(key), src: log.photos[key] as string }));
