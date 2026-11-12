import { LoaderCircle } from "lucide-react";
import { Button } from "@/components/ui/button";
import {
   Dialog,
   DialogClose,
   DialogContent,
   DialogDescription,
   DialogFooter,
   DialogHeader,
   DialogTitle,
} from "@/components/ui/dialog";

type ConfirmDialogProps = {
   open: boolean;
   onOpenChange: (open: boolean) => void;
   title: string;
   description: string;
   confirmLabel: string;
   destructive?: boolean;
   /**
    * Isi saat aksi menunggu request. Dialog tetap terbuka dengan spinner sampai pemanggil menutupnya.
    * Tanpa prop ini, dialog langsung tertutup saat dikonfirmasi.
    */
   loading?: boolean;
   onConfirm: () => void;
};

export function ConfirmDialog({ open, onOpenChange, title, description, confirmLabel, destructive = false, loading, onConfirm }: ConfirmDialogProps) {
   const waitsForRequest = loading !== undefined;

   return (
      // Dialog tidak bisa ditutup selama request berjalan
      <Dialog open={open} onOpenChange={(value) => !loading && onOpenChange(value)}>
         <DialogContent>
            <DialogHeader>
               <DialogTitle>{title}</DialogTitle>
               <DialogDescription>{description}</DialogDescription>
            </DialogHeader>
            <DialogFooter>
               <DialogClose asChild>
                  <Button variant="outline" disabled={loading}>Batal</Button>
               </DialogClose>
               <Button
                  variant={destructive ? "destructive" : "default"}
                  disabled={loading}
                  onClick={() => {
                     if (!waitsForRequest) onOpenChange(false);
                     onConfirm();
                  }}
               >
                  {loading && <LoaderCircle className="h-4 w-4 animate-spin" />}
                  {confirmLabel}
               </Button>
            </DialogFooter>
         </DialogContent>
      </Dialog>
   );
}
