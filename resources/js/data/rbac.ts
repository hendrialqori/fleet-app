// Data dummy RBAC mengikuti struktur tabel: users, user_roles, roles, role_permissions, permissions.
// Dipakai halaman User dan Permission sampai endpoint backend tersedia.

export type User = {
   id: number;
   name: string;
   email: string;
   created_at: string; // ISO datetime
};

export type UserRole = {
   user_id: number;
   role_id: number;
};

export type Role = {
   id: number;
   name: string;
   description: string;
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

const CRUD = ["create", "read", "update", "delete"];

const resources: [string, string[]][] = [
   ["rekap", ["read"]],
   ["log-activity-driver", CRUD],
   ["finding-report-fleet", CRUD],
   ["fleet", CRUD],
   ["driver", CRUD],
   ["user", CRUD],
   ["permission", CRUD],
];

export const mockPermissions: PermissionRow[] = resources
   .flatMap(([resource, actions]) => actions.map((action) => ({ resource, action })))
   .map((row, index) => ({ id: index + 1, ...row }));

export const mockRoles: Role[] = [
   { id: 1, name: "super-admin", description: "Akses penuh ke semua menu" },
   { id: 2, name: "admin-fleet", description: "Mengelola laporan dan data driver" },
   { id: 3, name: "admin-it", description: "Mengelola master data, user dan permission" },
   { id: 4, name: "supervisor", description: "Hanya melihat laporan" },
];

// Bentuk baris role_permissions dari daftar "resource:action" ("resource:" berarti semua action resource tsb)
const grant = (roleId: number, keys: string[]): RolePermission[] =>
   mockPermissions
      .filter((row) => keys.some((key) => key === `${row.resource}:${row.action}` || key === `${row.resource}:`))
      .map((row) => ({ role_id: roleId, permission_id: row.id }));

export const mockRolePermissions: RolePermission[] = [
   ...mockPermissions.map((row) => ({ role_id: 1, permission_id: row.id })),
   ...grant(2, ["rekap:read", "log-activity-driver:", "finding-report-fleet:", "fleet:read", "driver:"]),
   ...grant(3, ["rekap:read", "log-activity-driver:read", "finding-report-fleet:read", "fleet:", "driver:", "user:", "permission:"]),
   ...grant(4, ["rekap:read", "log-activity-driver:read", "finding-report-fleet:read"]),
];

export const mockUsers: User[] = [
   { id: 1, name: "Hendri Alqori", email: "hendrialqori@pb1.co.id", created_at: "2026-09-01T08:15:00" },
   { id: 2, name: "Andi Saputra", email: "andi@pb1.co.id", created_at: "2026-09-10T09:30:12" },
   { id: 3, name: "Budi Santoso", email: "budi@pb1.co.id", created_at: "2026-10-02T13:05:45" },
   { id: 4, name: "Citra Lestari", email: "citra@pb1.co.id", created_at: "2026-10-20T16:42:08" },
];

export const mockUserRoles: UserRole[] = [
   { user_id: 1, role_id: 1 },
   { user_id: 2, role_id: 2 },
   { user_id: 3, role_id: 3 },
   { user_id: 4, role_id: 4 },
   { user_id: 4, role_id: 2 },
];
