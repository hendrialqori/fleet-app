import { Checkbox } from "@/components/ui/checkbox";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { getResources, sortActions, type PermissionRow } from "./types";

type PermissionMatrixProps = {
   permissions: PermissionRow[];
   // permission_id yang dicentang untuk role terpilih
   value: ReadonlySet<number>;
   onChange: (value: Set<number>) => void;
   // true = hanya lihat (user tanpa permission permissions:update)
   disabled?: boolean;
};

type CheckState = boolean | "indeterminate";

const checkState = (ids: number[], value: ReadonlySet<number>): CheckState => {
   const count = ids.filter((id) => value.has(id)).length;
   if (count === 0) return false;
   return count === ids.length ? true : "indeterminate";
};

export function PermissionMatrix({ permissions, value, onChange, disabled = false }: PermissionMatrixProps) {
   const resources = getResources(permissions);
   const actions = sortActions(permissions.map((row) => row.action));
   const find = (resource: string, action: string) => permissions.find((row) => row.resource === resource && row.action === action);
   const idsWhere = (predicate: (row: PermissionRow) => boolean) => permissions.filter(predicate).map((row) => row.id);

   // Centang (true) menambahkan semua permission; selain itu (termasuk dari indeterminate) melepas semuanya
   const setMany = (ids: number[], checked: CheckState) => {
      const next = new Set(value);
      ids.forEach((id) => (checked === true ? next.add(id) : next.delete(id)));
      onChange(next);
   };

   if (resources.length === 0) {
      return <p className="rounded-md border py-10 text-center text-sm text-muted-foreground">Belum ada resource. Tambahkan di tab Resource.</p>;
   }

   return (
      <Table>
         <TableHeader className="bg-[#FAFAFB]">
            <TableRow>
               <TableHead>Resource</TableHead>
               {actions.map((action) => {
                  const ids = idsWhere((row) => row.action === action);
                  return (
                     <TableHead key={action} className="w-24 text-center">
                        <label className="inline-flex cursor-pointer items-center gap-2 capitalize">
                           <Checkbox
                              disabled={disabled}
                              checked={checkState(ids, value)}
                              onCheckedChange={(checked) => setMany(ids, checked)}
                              aria-label={`${action} semua resource`}
                           />
                           {action}
                        </label>
                     </TableHead>
                  );
               })}
               <TableHead className="w-24 text-center">Semua</TableHead>
            </TableRow>
         </TableHeader>
         <TableBody>
            {resources.map((resource) => {
               const rowIds = idsWhere((row) => row.resource === resource);
               return (
                  <TableRow key={resource}>
                     <TableCell className="font-mono text-xs font-medium">{resource}</TableCell>
                     {actions.map((action) => {
                        const permission = find(resource, action);
                        return (
                           <TableCell key={action} className="text-center">
                              {permission ? (
                                 <Checkbox
                                    disabled={disabled}
                                    className="mx-auto"
                                    checked={value.has(permission.id)}
                                    onCheckedChange={(checked) => setMany([permission.id], checked)}
                                    aria-label={`${resource}:${action}`}
                                 />
                              ) : (
                                 <span className="text-muted-foreground" aria-label="Tidak tersedia">–</span>
                              )}
                           </TableCell>
                        );
                     })}
                     <TableCell className="text-center">
                        <Checkbox
                           disabled={disabled}
                           className="mx-auto"
                           checked={checkState(rowIds, value)}
                           onCheckedChange={(checked) => setMany(rowIds, checked)}
                           aria-label={`Semua action ${resource}`}
                        />
                     </TableCell>
                  </TableRow>
               );
            })}
         </TableBody>
      </Table>
   );
}
