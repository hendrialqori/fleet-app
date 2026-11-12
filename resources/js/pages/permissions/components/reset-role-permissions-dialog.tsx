import { ConfirmDialog } from "@/components/confirm-dialog";
import type { Role } from "@/types/rbac";

type ResetRolePermissionsDialogProps = {
   role: Role;
   open: boolean;
   onOpenChange: (open: boolean) => void;
   onReset: () => void;
};

// Batalkan centang permission yang belum disimpan (tanpa request ke server)
export function ResetRolePermissionsDialog({ role, open, onOpenChange, onReset }: ResetRolePermissionsDialogProps) {
   return (
      <ConfirmDialog
         open={open}
         onOpenChange={onOpenChange}
         title="Reset perubahan?"
         description={`Perubahan permission role ${role.name} yang belum disimpan akan dibatalkan.`}
         confirmLabel="Reset"
         destructive
         onConfirm={onReset}
      />
   );
}
