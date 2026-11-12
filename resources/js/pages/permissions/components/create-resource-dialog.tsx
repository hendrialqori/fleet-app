import { useState } from "react";
import { router } from "@inertiajs/react";
import { LoaderCircle } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { useFormErrors } from "@/hooks/use-form-errors";
import { IDENTIFIER_HINT } from "../schema/identifier";
import { resourceSchema } from "../schema/resource";
import { ResourceActionFields } from "./resource-action-fields";
import { DEFAULT_ACTIONS, sortActions } from "./types";

type CreateResourceDialogProps = {
   open: boolean;
   onOpenChange: (open: boolean) => void;
};

// POST /permission-resources: satu baris permissions untuk setiap action yang dipilih.
// Halaman memasang ulang komponen (key) setiap dialog dibuka agar form selalu kosong.
export function CreateResourceDialog({ open, onOpenChange }: CreateResourceDialogProps) {
   const [resource, setResource] = useState("");
   const [options, setOptions] = useState<string[]>(DEFAULT_ACTIONS);
   const [selected, setSelected] = useState<Set<string>>(new Set());
   const f = useFormErrors<"resource" | "actions">();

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
      router.post(route("permission-resources.store"), values, {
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
               <DialogTitle>Tambah Resource</DialogTitle>
               <DialogDescription>Buat resource (halaman) beserta action yang tersedia</DialogDescription>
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
                  <DialogFooter>
                     <DialogClose asChild>
                        <Button type="button" variant="outline">Batal</Button>
                     </DialogClose>
                     <Button type="submit" disabled={f.processing}>
                        {f.processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                        Tambah
                     </Button>
                  </DialogFooter>
               </FieldGroup>
            </form>
         </DialogContent>
      </Dialog>
   );
}
