// Bentuk data kendaraan yang dikirim server (lihat App\Http\Controllers\Vehicle\VehicleController)

export type Vehicle = {
    id: number;
    plate_number: string; // format baku, contoh "KB 8082 CG"
    brand_model: string;
    photo_url: string | null;
    created_at: string | null; // ISO datetime
};
