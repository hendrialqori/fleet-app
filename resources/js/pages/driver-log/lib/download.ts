import type { DriverLogPhotoField } from '../schema/driver-log';

// URL unduh foto log ukuran asli; server membalas sebagai lampiran dengan nama file yang mudah dikenali,
// contoh "nota-bbm_KB-8082-CG_2026-12-03.jpg" (DriverLogController::downloadPhoto)
export const photoDownloadUrl = (logId: number, photo: DriverLogPhotoField) => route('driver-logs.photos.download', { driverLog: logId, photo });
