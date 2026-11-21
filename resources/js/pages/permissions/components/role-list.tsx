import { Pencil } from "lucide-react";
import { cn } from "cn";
import { Button } from "@/components/ui/button";
import type { Role } from "./types";

type RoleListProps = {
   roles: Role[];
   selectedId: number;
   isDirty: (roleId: number) => boolean;
   onSelect: (roleId: number) => void;
   // Tanpa onEdit tombol edit disembunyikan (user tanpa permission permissions:update)
   onEdit?: (role: Role) => void;
};

export function RoleList({ roles, selectedId, isDirty, onSelect, onEdit }: RoleListProps) {
   return (
      <nav aria-label="Daftar role" className="flex flex-col gap-1">
         {roles.map((role) => (
            // Card role: area utama memilih role, tombol pensil di pojok membuka dialog edit
            <div
               key={role.id}
               className={cn(
                  "relative rounded-lg border transition-colors hover:bg-muted",
                  role.id === selectedId ? "border-primary bg-primary/5" : "border-transparent"
               )}
            >
               <button
                  type="button"
                  onClick={() => onSelect(role.id)}
                  aria-current={role.id === selectedId}
                  className="flex w-full items-center rounded-md py-2 pr-10 pl-3 text-left focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
               >
                  <span className="flex min-w-0 flex-col gap-0.5">
                     <span className="flex items-center gap-2 text-sm font-medium">
                        {role.name}
                        {isDirty(role.id) && (
                           <span className="size-1.5 rounded-full bg-primary" aria-label="Belum disimpan" title="Belum disimpan" />
                        )}
                     </span>
                     {role.description && <span className="truncate text-xs text-muted-foreground">{role.description}</span>}
                  </span>
               </button>
               {onEdit && (
                  <Button
                     type="button"
                     variant="ghost"
                     size="icon-sm"
                     className="absolute top-1/2 right-1.5 -translate-y-1/2"
                     aria-label={`Edit role ${role.name}`}
                     onClick={() => onEdit(role)}
                  >
                     <Pencil />
                  </Button>
               )}
            </div>
         ))}
      </nav>
   );
}
