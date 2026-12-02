// Bentuk data pengajuan service di admin app (lihat App\Http\Controllers\ServiceRequest\ServiceRequestController)

export type ServiceRequestStatus = 'pending' | 'approved' | 'completed';

export type ServiceRequest = {
    id: number;
    status: ServiceRequestStatus;
    // Salinan plat saat pengajuan dibuat
    plate_number: string;
    // null jika kendaraannya sudah dihapus
    brand_model: string | null;
    // null jika pengemudinya sudah dihapus
    driver_name: string | null;
    service_date: string; // yyyy-MM-dd
    departed_at: string | null; // ISO datetime
    returned_at: string | null; // ISO datetime, diisi saat selesai
    workshop_name: string | null;
    complaint: string;
    // Label jenis service, contoh ["Ganti Oli", "Service AC"]
    service_types: string[];
    // Pekerjaan di luar pengajuan, urut sesuai nomor
    additional_items: string[];
    approved_at: string | null; // ISO datetime
    approver_name: string | null;
    completed_at: string | null; // ISO datetime
    created_at: string; // ISO datetime, waktu pengajuan
};
