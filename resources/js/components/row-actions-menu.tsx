import { useState } from "react";
import { EllipsisVertical, Pencil, Trash } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";

export type RowAction = {
   label: string;
   icon: React.ReactNode;
   onClick: () => void;
};

type RowActionsMenuProps = {
   label: string;
   // Aksi tambahan yang tampil di atas Edit / Hapus
   actions?: RowAction[];
   // Tanpa onEdit / onDelete tombolnya disembunyikan (user tanpa permission); tanpa aksi sama sekali menu tidak tampil
   onEdit?: () => void;
   onDelete?: () => void;
};

// Menu aksi baris tabel (titik tiga -> Edit / Hapus), mengikuti gaya halaman Driver.
// Popover ditutup dulu sebelum aksi dijalankan agar dialog yang dibuka tidak tertumpuk popover.
export function RowActionsMenu({ label, actions = [], onEdit, onDelete }: RowActionsMenuProps) {
   const [open, setOpen] = useState(false);

   const run = (action: () => void) => () => {
      setOpen(false);
      action();
   };

   if (actions.length === 0 && !onEdit && !onDelete) return null;

   return (
      <Popover open={open} onOpenChange={setOpen}>
         <PopoverTrigger asChild>
            <Button variant="ghost" size="icon" aria-label={`Aksi ${label}`}>
               <EllipsisVertical />
            </Button>
         </PopoverTrigger>
         <PopoverContent className="w-auto min-w-25 p-1 gap-1" align="end">
            {actions.map((action) => (
               <Button key={action.label} variant="outline" className="justify-start" size="sm" onClick={run(action.onClick)}>
                  {action.icon}
                  {action.label}
               </Button>
            ))}
            {onEdit && (
               <Button variant="outline" className="justify-start" size="sm" onClick={run(onEdit)}>
                  <Pencil />
                  Edit
               </Button>
            )}
            {onDelete && (
               <Button variant="outline" className="justify-start" size="sm" onClick={run(onDelete)}>
                  <Trash />
                  Hapus
               </Button>
            )}
         </PopoverContent>
      </Popover>
   );
}
