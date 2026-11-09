// Fungsi pengecekan permission (tanpa React).
// Permission berasal dari tabel `permissions` (resource + action) dan dikirim backend
// sebagai array string "{resource}:{action}", contoh ["driver:create", "driver:read"].

export type PermissionKey = `${string}:${string}`;

export const permissionKey = (resource: string, action: string): PermissionKey => `${resource}:${action}`;

// TODO: ganti menjadi false setelah backend mengirim auth.permissions,
// agar user tanpa data permission tidak mendapat akses apa pun
const ALLOW_WHEN_UNKNOWN = true;

/**
 * Cek apakah daftar permission user mengizinkan satu permission.
 * `granted` bernilai null/undefined berarti data permission belum tersedia.
 *
 * @example allowPerm(["driver:create", "driver:read"], "driver:create") // true
 */
export function allowPerm(granted: readonly string[] | null | undefined, required: PermissionKey): boolean {
   if (!granted) return ALLOW_WHEN_UNKNOWN;
   return granted.includes(required);
}

/** true jika minimal satu permission diizinkan */
export const allowAny = (granted: readonly string[] | null | undefined, required: readonly PermissionKey[]) =>
   required.some((permission) => allowPerm(granted, permission));

/** true jika semua permission diizinkan */
export const allowAll = (granted: readonly string[] | null | undefined, required: readonly PermissionKey[]) =>
   required.every((permission) => allowPerm(granted, permission));
