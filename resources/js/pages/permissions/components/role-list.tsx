import { cn } from "cn";
import type { Role } from "./types";

type RoleListProps = {
   roles: Role[];
   selectedId: number;
   isDirty: (roleId: number) => boolean;
   onSelect: (roleId: number) => void;
};

export function RoleList({ roles, selectedId, isDirty, onSelect }: RoleListProps) {
   return (
      <nav aria-label="Daftar role" className="flex flex-col gap-1">
         {roles.map((role) => (
            <button
               key={role.id}
               type="button"
               onClick={() => onSelect(role.id)}
               aria-current={role.id === selectedId}
               className={cn(
                  "flex flex-col gap-0.5 rounded-md border px-3 py-2 text-left transition-colors hover:bg-muted focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none",
                  role.id === selectedId ? "border-primary bg-primary/5" : "border-transparent"
               )}
            >
               <span className="flex items-center gap-2 text-sm font-medium">
                  {role.name}
                  {isDirty(role.id) && (
                     <span className="size-1.5 rounded-full bg-primary" aria-label="Belum disimpan" title="Belum disimpan" />
                  )}
               </span>
               {role.description && <span className="text-xs text-muted-foreground">{role.description}</span>}
            </button>
         ))}
      </nav>
   );
}
