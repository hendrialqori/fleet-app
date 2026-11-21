// Bentuk data lokasi cabang yang dikirim server (lihat App\Http\Controllers\Location\LocationController)

export type Location = {
    id: number;
    name: string;
    address: string | null;
    // Jumlah kendaraan yang ditempatkan di lokasi ini; lokasi tidak bisa dihapus selama lebih dari 0
    vehicles_count: number;
    created_at: string | null; // ISO datetime
};

// Pilihan lokasi di form & filter kendaraan
export type LocationOption = Pick<Location, 'id' | 'name'>;
