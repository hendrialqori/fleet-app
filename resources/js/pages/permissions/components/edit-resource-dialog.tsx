import { useState } from "react";
import { router } from "@inertiajs/react";
import { LoaderCircle } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { useFormErrors } from "@/hooks/use-form-errors";
import { IDENTIFIER_HINT } from "../schema/identifier";
import { resourceSchema, type ResourceFormValues } from "../schema/resource";
import { ResourceActionFields } from "./resource-action-fields";
import { DEFAULT_ACTIONS, sortActions } from "./types";

type EditResourceDialogProps = {
   // Resource yang diedit beserta action yang sudah ada
   resource: ResourceFormValues;
   open: boolean;
   onOpenChange: (open: boolean) => void;
};

// PUT /permission-resources/{resource}: ganti nama, tambah action baru, hapus action yang dilepas.
// Isi form diambil dari props saat dipasang; halaman memasang ulang (key) setiap dialog dibuka.
export function EditResourceDialog({ resource: initial, open, onOpenChange }: EditResourceDialogProps) {
   const [resource, setResource] = useState(initial.resource);
   const [options, setOptions] = useState<string[]>(() => sortActions([...DEFAULT_ACTIONS, ...initial.actions]));
   const [selected, setSelected] = useState<Set<string>>(() => new Set(initial.actions));
   const f = useFormErrors<"resource" | "actions">();

   // Action yang dilepas ikut menghapus centang permission-nya di semua role (cascade di server)
   const removedActions = initial.actions.filter((action) => !selected.has(action));

   const toggleAction = (action: string, checked: boolean) => {
      setSelected((current) => {
         const next = new Set(current);
         if (checked) next.add(action);
         else next.delete(action);
         return next;
      });
      f.clearError("actions");
   };

   const addOption = (action: string) => {
      setOptions((current) => sortActions([...current, action]));
      toggleAction(action, true);
   };

   const handleSubmit = (event: React.FormEvent) => {
      event.preventDefault();
      const values = f.validate(resourceSchema, { resource, actions: sortActions(selected) });
      if (!values) return;

      const helpers = f.helpers(() => onOpenChange(false));
      router.put(route("permission-resources.update", initial.resource), values, {
         preserveScroll: true,
         preserveState: true,
         onSuccess: helpers.close,
         onError: helpers.setErrors,
      });
   };

   return (
      <Dialog open={open} onOpenChange={onOpenChange}>
         <DialogContent>
            <DialogHeader>
               <DialogTitle>Edit Resource</DialogTitle>
               <DialogDescription>Ubah nama resource dan action yang tersedia</DialogDescription>
            </DialogHeader>
            <form onSubmit={handleSubmit}>
               <FieldGroup>
                  <Field data-invalid={!!f.errors.resource}>
                     <FieldLabel htmlFor="resource-name">Nama Resource</FieldLabel>
                     <Input
                        id="resource-name"
                        placeholder="Contoh: product"
                        value={resource}
                        aria-invalid={!!f.errors.resource}
                        onChange={(event) => {
                           setResource(event.target.value);
                           f.clearError("resource");
                        }}
                        autoFocus
                     />
                     {f.errors.resource ? <FieldError>{f.errors.resource}</FieldError> : <FieldDescription>{IDENTIFIER_HINT}</FieldDescription>}
                  </Field>
                  <ResourceActionFields options={options} selected={selected} error={f.errors.actions} onToggle={toggleAction} onAddOption={addOption} />
                  {removedActions.length > 0 && (
                     <p className="rounded-md border border-destructive/30 bg-destructive/5 px-3 py-2 text-sm text-destructive">
                        Action <strong>{removedActions.join(", ")}</strong> akan dihapus beserta centang permission-nya di semua role.
                     </p>
                  )}
                  <DialogFooter>
                     <DialogClose asChild>
                        <Button type="button" variant="outline">Batal</Button>
                     </DialogClose>
                     <Button type="submit" disabled={f.processing}>
                        {f.processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                        Simpan
                     </Button>
                  </DialogFooter>
               </FieldGroup>
            </form>
         </DialogContent>
      </Dialog>
   );
}
