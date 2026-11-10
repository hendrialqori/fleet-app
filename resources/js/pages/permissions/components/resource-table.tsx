import { useState } from "react";
import { ConfirmDialog } from "@/components/confirm-dialog";
import { RowActionsMenu } from "@/components/row-actions-menu";
import { Badge } from "@/components/ui/badge";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { ResourceFormDialog, type ResourceFormValues } from "./resource-form-dialog";
import type { SubmitHelpers } from "@/types/rbac";
import { getResources, sortActions, type PermissionRow } from "./types";

type ResourceTableProps = {
   permissions: PermissionRow[];
   onUpdate: (previous: string, values: ResourceFormValues, helpers: SubmitHelpers) => void;
   onDelete: (resource: string) => void;
};

export function ResourceTable({ permissions, onUpdate, onDelete }: ResourceTableProps) {
   const [editing, setEditing] = useState<string | null>(null);
   const [deleting, setDeleting] = useState<string | null>(null);
   const resources = getResources(permissions);
   const actionsOf = (resource: string) => sortActions(permissions.filter((row) => row.resource === resource).map((row) => row.action));

   return (
      <>
         <Table>
            <TableHeader>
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
                     <TableCell className="font-mono text-xs">{resource}</TableCell>
                     <TableCell>
                        <div className="flex flex-wrap gap-1">
                           {actionsOf(resource).map((action) => (
                              <Badge key={action} variant="secondary">{action}</Badge>
                           ))}
                        </div>
                     </TableCell>
                     <TableCell className="text-right">
                        <RowActionsMenu label={resource} onEdit={() => setEditing(resource)} onDelete={() => setDeleting(resource)} />
                     </TableCell>
                  </TableRow>
               ))}
            </TableBody>
         </Table>

         {editing && (
            <ResourceFormDialog
               key={editing}
               open
               onOpenChange={(open) => !open && setEditing(null)}
               initial={{ resource: editing, actions: actionsOf(editing) }}
               existingResources={resources}
               title="Edit Resource"
               description="Ubah nama resource dan action yang tersedia"
               submitLabel="Simpan"
               onSubmit={(values, helpers) => onUpdate(editing, values, helpers)}
            />
         )}
         <ConfirmDialog
            open={deleting !== null}
            onOpenChange={(open) => !open && setDeleting(null)}
            title="Hapus resource?"
            description={`Semua permission resource "${deleting}" beserta centangnya di semua role akan dihapus. Aksi ini tidak dapat diurungkan.`}
            confirmLabel="Hapus"
            destructive
            onConfirm={() => deleting && onDelete(deleting)}
         />
      </>
   );
}
