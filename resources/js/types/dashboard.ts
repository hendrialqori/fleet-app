// Bentuk props halaman dashboard (lihat App\Http\Controllers\DashboardController).
// Setiap bagian bernilai null jika user tidak punya permission-nya.

import type { DriverLogPhotoField } from '@/pages/driver-log/schema/driver-log';
import type { ActivityLogEntry } from '@/types/activity-log';

// Aktivitas terbaru semua pelaku (hanya untuk super admin)
export type RecentActivity = ActivityLogEntry & {
    actor_type: 'user' | 'driver';
};

export type DashboardList<T> = {
    data: T[];
    // Jumlah seluruh data; daftar hanya memuat beberapa baris teratas
    total: number;
};

export type DailyLogCount = {
    date: string; // yyyy-mm-dd
    complete: number;
    incomplete: number;
};

export type IncompleteLog = {
    id: number;
    date: string; // yyyy-mm-dd, tanggal log (untuk filter halaman log)
    created_at: string; // ISO datetime, waktu upload pertama
    driver_name: string | null;
    plate_number: string | null;
    // Foto wajib yang belum diunggah
    missing: DriverLogPhotoField[];
};

export type LogSummary = {
    summary: {
        logged: number;
        incomplete: number;
        refueled: number;
        vehicles_used: number;
        vehicles_total: number;
    };
    // 30 hari terakhir, urut lama -> baru
    daily: DailyLogCount[];
    // Hari ini
    incomplete: DashboardList<IncompleteLog>;
};

export type IdleVehicle = {
    id: number;
    plate_number: string;
    brand_model: string | null;
    location: string | null; // nama lokasi; null jika belum diatur
    last_used: string | null; // yyyy-mm-dd; null jika belum pernah dipakai
};

export type PendingDriver = {
    id: number;
    username: string;
    fullname: string;
    created_at: string; // ISO datetime
};
