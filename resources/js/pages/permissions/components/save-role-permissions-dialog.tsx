import { useState } from "react";
import { router } from "@inertiajs/react";
import { ConfirmDialog } from "@/components/confirm-dialog";
import type { Role } from "@/types/rbac";

type SaveRolePermissionsDialogProps = {
   role: Role;
   // permission_id yang dicentang untuk role ini
   permissionIds: number[];
   open: boolean;
   onOpenChange: (open: boolean) => void;
   onSaved: () => void;
};

// PUT /roles/{role}/permissions: simpan hasil centang permission sebuah role
export function SaveRolePermissionsDialog({ role, permissionIds, open, onOpenChange, onSaved }: SaveRolePermissionsDialogProps) {
   const [processing, setProcessing] = useState(false);

   const save = () =>
      router.put(
         route("roles.permissions.update", role.id),
         { permission_ids: permissionIds },
         {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setProcessing(true),
            onSuccess: onSaved,
            onFinish: () => {
               setProcessing(false);
               onOpenChange(false);
            },
         }
      );

   return (
      <ConfirmDialog
         open={open}
         onOpenChange={onOpenChange}
         title="Simpan permission?"
         description={`Permission role ${role.name} akan diperbarui. User dengan role ini akan mengikuti hak akses yang baru.`}
         confirmLabel="Simpan"
         loading={processing}
         onConfirm={save}
      />
   );
}
