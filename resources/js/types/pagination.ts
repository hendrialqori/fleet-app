// Data berhalaman dari server (dibentuk controller dari LengthAwarePaginator Laravel)
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    // Nomor urut item pertama & terakhir di halaman ini; null jika halaman kosong
    from: number | null;
    to: number | null;
};
