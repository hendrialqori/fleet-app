import { useMemo } from "react";
import { usePage } from "@inertiajs/react";
import { allowAll, allowAny, allowPerm, type PermissionKey } from "@/lib/permissions";
import type { SharedData } from "@/types";

/**
 * Permission user yang sedang login, dibaca dari props Inertia `auth.permissions`.
 *
 * @example
 * const { allowPerm } = usePermission();
 * {allowPerm("driver:create") && <Button>Tambah Driver</Button>}
 */
export function usePermission() {
   const { auth } = usePage<SharedData>().props;
   const permissions = auth?.permissions;

   return useMemo(
      () => ({
         permissions,
         allowPerm: (required: PermissionKey) => allowPerm(permissions, required),
         allowAny: (required: readonly PermissionKey[]) => allowAny(permissions, required),
         allowAll: (required: readonly PermissionKey[]) => allowAll(permissions, required),
      }),
      [permissions]
   );
}
