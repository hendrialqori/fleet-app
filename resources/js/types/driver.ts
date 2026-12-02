// Bentuk data driver yang dikirim server (lihat App\Http\Controllers\Driver\DriverController)

// Jabatan driver, sama dengan App\Models\Driver::POSITIONS
export const DRIVER_POSITIONS = [
    { value: 'driver', label: 'Driver' },
    { value: 'supervisor-driver', label: 'Supervisor Driver' },
] as const;

export type DriverPosition = (typeof DRIVER_POSITIONS)[number]['value'];

export const driverPositionLabel = (position: DriverPosition) => DRIVER_POSITIONS.find((item) => item.value === position)?.label ?? position;

export type Driver = {
    id: number;
    username: string;
    fullname: string;
    position: DriverPosition;
    password: string; // plain text
    verified_at: string | null; // ISO datetime; null = belum aktif
    photo_url: string | null;
    created_at: string | null; // ISO datetime
};
