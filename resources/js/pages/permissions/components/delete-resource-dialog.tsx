import { useState } from "react";
import { router } from "@inertiajs/react";
import { ConfirmDialog } from "@/components/confirm-dialog";

type DeleteResourceDialogProps = {
   resource: string;
   open: boolean;
   onOpenChange: (open: boolean) => void;
};

// DELETE /permission-resources/{resource}: hapus semua permission resource ini beserta centangnya di semua role
export function DeleteResourceDialog({ resource, open, onOpenChange }: DeleteResourceDialogProps) {
   const [processing, setProcessing] = useState(false);

   const remove = () =>
      router.delete(route("permission-resources.destroy", resource), {
         preserveScroll: true,
         preserveState: true,
         onStart: () => setProcessing(true),
         onFinish: () => {
            setProcessing(false);
            onOpenChange(false);
         },
      });

   return (
      <ConfirmDialog
         open={open}
         onOpenChange={onOpenChange}
         title="Hapus resource?"
         description={`Semua permission resource "${resource}" beserta centangnya di semua role akan dihapus. Aksi ini tidak dapat diurungkan.`}
         confirmLabel="Hapus"
         destructive
         loading={processing}
         onConfirm={remove}
      />
   );
}
