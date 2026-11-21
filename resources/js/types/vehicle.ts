// Bentuk data kendaraan yang dikirim server (lihat App\Http\Controllers\Vehicle\VehicleController)

export type Vehicle = {
    id: number;
    plate_number: string; // format baku, contoh "KB 8082 CG"
    brand_model: string;
    // Lokasi cabang; null jika belum diatur
    location_id: number | null;
    location_name: string | null;
    photo_url: string | null;
    created_at: string | null; // ISO datetime
};
