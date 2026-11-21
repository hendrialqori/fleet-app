import { useMemo } from "react";
import { usePage } from "@inertiajs/react";
import { allowAll, allowAny, allowPerm, type PermissionKey } from "@/lib/permissions";
import type { SharedData } from "@/types";

// Satu permission, atau beberapa permission (cukup salah satu yang dimiliki)
export type PermissionRequirement = PermissionKey | readonly PermissionKey[];

/**
 * Permission user yang sedang login, dibaca langsung dari props Inertia `auth.permissions`,
 * jadi bisa dipakai di komponen mana pun tanpa mengoper permission lewat props.
 *
 * @example
 * const { can, guard } = usePermission();
 * {can("drivers:create") && <Button>Tambah Pengemudi</Button>}
 * <TableRowActions onEdit={guard("drivers:update", () => onEdit(driver))} />
 */
export function usePermission() {
   const { auth } = usePage<SharedData>().props;
   const permissions = auth?.permissions;

   return useMemo(() => {
      const can = (required: PermissionRequirement) =>
         typeof required === "string" ? allowPerm(permissions, required) : allowAny(permissions, required);

      return {
         permissions,
         can,
         allowPerm: (required: PermissionKey) => allowPerm(permissions, required),
         allowAny: (required: readonly PermissionKey[]) => allowAny(permissions, required),
         allowAll: (required: readonly PermissionKey[]) => allowAll(permissions, required),
         /**
          * Kembalikan `action` jika user punya permission-nya, selain itu `undefined`.
          * Cocok untuk prop aksi opsional (onEdit, onDelete, onSelect): aksi tanpa izin otomatis tidak ditampilkan.
          */
         guard: <T extends (...args: never[]) => unknown>(required: PermissionRequirement, action: T): T | undefined =>
            can(required) ? action : undefined,
      };
   }, [permissions]);
}
