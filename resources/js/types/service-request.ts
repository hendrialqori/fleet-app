// Bentuk data pengajuan service di admin app (lihat App\Http\Controllers\ServiceRequest\ServiceRequestController)

export type ServiceRequestStatus = 'pending' | 'approved' | 'completed' | 'rejected';

// ServiceRequestPhoto::TYPES: dokumentasi (saat mengajukan) dan bukti service (setelah di-approve)
export type ServiceRequestPhotoType = 'documentation' | 'proof';

export type ServiceRequestPhoto = {
    id: number;
    url: string; // WebP terkompres
    thumbnail_url: string; // thumbnail kecil, atau foto aslinya jika belum ada
    created_at: string; // ISO datetime, waktu upload
};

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
    approved_at: string | null; // ISO datetime
    approver_name: string | null;
    // Penolakan (final); null jika tidak ditolak
    rejected_at: string | null; // ISO datetime
    rejection_reason: string | null;
    rejector_name: string | null;
    completed_at: string | null; // ISO datetime
    created_at: string; // ISO datetime, waktu pengajuan
    // Urut upload
    photos: Record<ServiceRequestPhotoType, ServiceRequestPhoto[]>;
};
