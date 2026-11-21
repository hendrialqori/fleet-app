import { RowActionsMenu } from "@/components/row-actions-menu";
import { Badge } from "@/components/ui/badge";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import type { ResourceFormValues } from "../schema/resource";
import { getResources, sortActions, type PermissionRow } from "./types";

type ResourceTableProps = {
   permissions: PermissionRow[];
   // Tanpa onEdit / onDelete aksinya disembunyikan (user tanpa permission)
   onEdit?: (resource: ResourceFormValues) => void;
   onDelete?: (resource: string) => void;
};

// Daftar resource beserta action-nya; dialog edit & hapus dibuka oleh halaman
export function ResourceTable({ permissions, onEdit, onDelete }: ResourceTableProps) {
   const resources = getResources(permissions);
   const actionsOf = (resource: string) => sortActions(permissions.filter((row) => row.resource === resource).map((row) => row.action));

   return (
      <Table>
         <TableHeader className="bg-[#FAFAFB]">
            <TableRow>
               <TableHead>Resource</TableHead>
               <TableHead>Action</TableHead>
               <TableHead className="pr-5 text-right">Aksi</TableHead>
            </TableRow>
         </TableHeader>
         <TableBody>
            {resources.length === 0 && (
               <TableRow>
                  <TableCell colSpan={3} className="py-10 text-center text-muted-foreground">Belum ada resource</TableCell>
               </TableRow>
            )}
            {resources.map((resource) => (
               <TableRow key={resource}>
                  <TableCell className="font-mono text-xs font-medium">{resource}</TableCell>
                  <TableCell>
                     <div className="flex flex-wrap gap-1">
                        {actionsOf(resource).map((action) => (
                           <Badge key={action} variant="secondary">{action}</Badge>
                        ))}
                     </div>
                  </TableCell>
                  <TableCell className="text-right">
                     <RowActionsMenu
                        label={resource}
                        onEdit={onEdit && (() => onEdit({ resource, actions: actionsOf(resource) }))}
                        onDelete={onDelete && (() => onDelete(resource))}
                     />
                  </TableCell>
               </TableRow>
            ))}
         </TableBody>
      </Table>
   );
}
