// Bentuk data RBAC yang dikirim server (lihat App\Http\Controllers\Rbac)

export type User = {
   id: number;
   name: string;
   email: string;
   email_verified_at: string | null; // ISO datetime; null = belum aktif
   created_at: string | null; // ISO datetime
   role_ids: number[];
};

export type Role = {
   id: number;
   name: string;
   description: string | null;
};

export type PermissionRow = {
   id: number;
   resource: string;
   action: string;
};

export type RolePermission = {
   role_id: number;
   permission_id: number;
};

// Diteruskan dialog form ke halaman agar dialog bisa ditutup atau menampilkan error validasi dari server
export type SubmitHelpers = {
   close: () => void;
   setErrors: (errors: Record<string, string>) => void;
};
