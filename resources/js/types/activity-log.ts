// Satu baris log aktivitas (ActorActivityLogController)
export type ActivityLogEntry = {
    id: number;
    action: string; // create, update, delete, login, logout
    module: string; // vehicle, driver, driver-log, auth, dst.
    description: string; // kalimat siap tampil, contoh "Admin Fleet menghapus data kendaraan dengan plat KB 1234 MP"
    created_at: string; // ISO datetime
};
