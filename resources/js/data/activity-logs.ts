import type { ActivityLog } from '@/types/activity-log';

// Data sementara (dummy) sampai tersedia endpoint backend; gambar placeholder agar pratinjau berfungsi
export const activityLogs: ActivityLog[] = [
    {
        id: 1,
        recorded_at: '2026-09-23T18:58:12+07:00',
        plate_number: 'KB 8546 YL',
        refueled: false,
        photos: {
            fuel_from_zero: null,
            odometer_start: null,
            odometer_end: 'https://images.unsplash.com/photo-1580273916550-e323be2ae537?w=800',
            fuel_receipt: null,
        },
    },
    {
        id: 2,
        recorded_at: '2026-09-23T19:04:44+07:00',
        plate_number: 'KB 8239 YM',
        refueled: false,
        photos: {
            fuel_from_zero: null,
            odometer_start: null,
            odometer_end: 'https://images.unsplash.com/photo-1542282088-72c9c27ed0cd?w=800',
            fuel_receipt: null,
        },
    },
    {
        id: 3,
        recorded_at: '2026-09-24T06:07:45+07:00',
        plate_number: 'KB 8417 YM',
        refueled: true,
        photos: {
            fuel_from_zero: 'https://images.unsplash.com/photo-1527012077209-b411333cda4a?w=800',
            odometer_start: null,
            odometer_end: null,
            fuel_receipt: null,
        },
    },
    {
        id: 4,
        recorded_at: '2026-09-24T06:44:34+07:00',
        plate_number: 'KB 8546 YL',
        refueled: false,
        photos: {
            fuel_from_zero: null,
            odometer_start: null,
            odometer_end: 'https://images.unsplash.com/photo-1580273916550-e323be2ae537?w=800',
            fuel_receipt: null,
        },
    },
    {
        id: 5,
        recorded_at: '2026-09-24T07:15:48+07:00',
        plate_number: 'KB 8145 YM',
        refueled: true,
        photos: {
            fuel_from_zero: null,
            odometer_start: 'https://images.unsplash.com/photo-1542282088-72c9c27ed0cd?w=800',
            odometer_end: null,
            fuel_receipt: 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?w=800',
        },
    },
];
