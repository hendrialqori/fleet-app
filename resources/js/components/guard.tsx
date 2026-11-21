import { usePermission, type PermissionRequirement } from '@/hooks/use-permission';

type GuardProps = {
    // Permission yang dibutuhkan; array = cukup salah satu, contoh ['drivers:update', 'drivers:delete']
    allow: PermissionRequirement;
    // Ditampilkan jika tidak punya permission; default tidak menampilkan apa pun
    fallback?: React.ReactNode;
    children: React.ReactNode;
};

/**
 * Tampilkan isi hanya jika user punya permission. Server tetap menolak aksinya lewat middleware route.
 *
 * @example
 * <Guard allow="drivers:create">
 *     <Button>Tambah Pengemudi</Button>
 * </Guard>
 */
export function Guard({ allow, fallback = null, children }: GuardProps) {
    const { can } = usePermission();

    return <>{can(allow) ? children : fallback}</>;
}
