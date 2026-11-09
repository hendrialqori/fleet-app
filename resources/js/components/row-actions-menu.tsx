import { useState } from "react";
import { EllipsisVertical, Pencil, Trash } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";

type RowActionsMenuProps = {
   label: string;
   onEdit: () => void;
   onDelete: () => void;
};

// Menu aksi baris tabel (titik tiga -> Edit / Hapus), mengikuti gaya halaman Driver.
// Popover ditutup dulu sebelum aksi dijalankan agar dialog yang dibuka tidak tertumpuk popover.
export function RowActionsMenu({ label, onEdit, onDelete }: RowActionsMenuProps) {
   const [open, setOpen] = useState(false);

   const run = (action: () => void) => () => {
      setOpen(false);
      action();
   };

   return (
      <Popover open={open} onOpenChange={setOpen}>
         <PopoverTrigger asChild>
            <Button variant="ghost" size="icon" aria-label={`Aksi ${label}`}>
               <EllipsisVertical />
            </Button>
         </PopoverTrigger>
         <PopoverContent className="w-25 p-1 gap-1" align="end">
            <Button variant="outline" className="justify-start" size="sm" onClick={run(onEdit)}>
               <Pencil />
               Edit
            </Button>
            <Button variant="outline" className="justify-start" size="sm" onClick={run(onDelete)}>
               <Trash />
               Hapus
            </Button>
         </PopoverContent>
      </Popover>
   );
}
