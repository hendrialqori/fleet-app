import { useState } from "react";
import { Plus } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import {
   Dialog,
   DialogClose,
   DialogContent,
   DialogDescription,
   DialogFooter,
   DialogHeader,
   DialogTitle,
   DialogTrigger,
} from "@/components/ui/dialog";
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel, FieldLegend, FieldSet } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import type { SubmitHelpers } from "@/types/rbac";
import { DEFAULT_ACTIONS, sortActions } from "./types";
import { IDENTIFIER_HINT, validateIdentifier } from "./validation";

export type ResourceFormValues = {
   resource: string;
   actions: string[];
};

type ResourceFormDialogProps = {
   // Diisi saat edit; kosong saat tambah
   initial?: ResourceFormValues;
   existingResources: string[];
   // Pakai trigger (tombol pembuka) atau kendalikan dari luar lewat open/onOpenChange
   trigger?: React.ReactNode;
   open?: boolean;
   onOpenChange?: (open: boolean) => void;
   title: string;
   description: string;
   submitLabel: string;
   onSubmit: (values: ResourceFormValues, helpers: SubmitHelpers) => void;
};

type Errors = { resource?: string; actions?: string; custom?: string };

export function ResourceFormDialog({ initial, existingResources, trigger, open, onOpenChange, title, description, submitLabel, onSubmit }: ResourceFormDialogProps) {
   const [internalOpen, setInternalOpen] = useState(false);
   // Nilai awal dari props; mode terkontrol memasang ulang komponen (key) untuk tiap resource
   const [resource, setResource] = useState(initial?.resource ?? "");
   const [options, setOptions] = useState<string[]>(() => sortActions([...DEFAULT_ACTIONS, ...(initial?.actions ?? [])]));
   const [selected, setSelected] = useState<Set<string>>(() => new Set(initial?.actions ?? []));
   const [customAction, setCustomAction] = useState("");
   const [errors, setErrors] = useState<Errors>({});
   const [processing, setProcessing] = useState(false);

   const isOpen = open ?? internalOpen;
   const setOpen = (value: boolean) => {
      setInternalOpen(value);
      onOpenChange?.(value);
   };

   const removedActions = initial ? initial.actions.filter((action) => !selected.has(action)) : [];

   const handleOpenChange = (value: boolean) => {
      setOpen(value);
      if (value) {
         setResource(initial?.resource ?? "");
         setOptions(sortActions([...DEFAULT_ACTIONS, ...(initial?.actions ?? [])]));
         setSelected(new Set(initial?.actions ?? []));
         setCustomAction("");
         setErrors({});
      }
   };

   const toggleAction = (action: string, checked: boolean) => {
      setSelected((current) => {
         const next = new Set(current);
         if (checked) next.add(action);
         else next.delete(action);
         return next;
      });
      setErrors((current) => ({ ...current, actions: undefined }));
   };

   const addCustomAction = () => {
      const invalid = validateIdentifier(customAction, "Action");
      if (invalid) return setErrors((current) => ({ ...current, custom: invalid }));
      if (options.includes(customAction)) return setErrors((current) => ({ ...current, custom: "Action sudah ada" }));
      setOptions((current) => sortActions([...current, customAction]));
      toggleAction(customAction, true);
      setCustomAction("");
   };

   const handleSubmit = (event: React.FormEvent) => {
      event.preventDefault();
      const next: Errors = {};
      next.resource = validateIdentifier(resource, "Nama resource") ?? undefined;
      if (!next.resource && existingResources.some((item) => item !== initial?.resource && item === resource)) {
         next.resource = "Nama resource sudah dipakai";
      }
      if (selected.size === 0) next.actions = "Pilih minimal satu action";
      if (next.resource || next.actions) return setErrors(next);
      setProcessing(true);
      onSubmit({ resource, actions: sortActions(selected) }, {
         close: () => {
            setProcessing(false);
            setOpen(false);
         },
         // Error server untuk "actions.N" ditampilkan di bawah daftar action
         setErrors: (server) => {
            setProcessing(false);
            const actionsError = Object.entries(server).find(([key]) => key.startsWith("actions"))?.[1];
            setErrors({ resource: server.resource, actions: actionsError });
         },
      });
   };

   return (
      <Dialog open={isOpen} onOpenChange={handleOpenChange}>
         {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}
         <DialogContent>
            <DialogHeader>
               <DialogTitle>{title}</DialogTitle>
               <DialogDescription>{description}</DialogDescription>
            </DialogHeader>
            <form onSubmit={handleSubmit}>
               <FieldGroup>
                  <Field data-invalid={!!errors.resource}>
                     <FieldLabel htmlFor="resource-name">Nama Resource</FieldLabel>
                     <Input
                        id="resource-name"
                        placeholder="Contoh: product"
                        value={resource}
                        aria-invalid={!!errors.resource}
                        onChange={(event) => {
                           setResource(event.target.value);
                           setErrors((current) => ({ ...current, resource: undefined }));
                        }}
                        autoFocus
                     />
                     {errors.resource ? <FieldError>{errors.resource}</FieldError> : <FieldDescription>{IDENTIFIER_HINT}</FieldDescription>}
                  </Field>

                  <FieldSet data-invalid={!!errors.actions}>
                     <FieldLegend variant="label">Action</FieldLegend>
                     <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        {options.map((action) => (
                           <label key={action} className="flex cursor-pointer items-center gap-2 text-sm">
                              <Checkbox checked={selected.has(action)} onCheckedChange={(checked) => toggleAction(action, checked === true)} />
                              {action}
                           </label>
                        ))}
                     </div>
                     {errors.actions && <FieldError>{errors.actions}</FieldError>}
                  </FieldSet>

                  <Field data-invalid={!!errors.custom}>
                     <FieldLabel htmlFor="custom-action">Action lain</FieldLabel>
                     <div className="flex gap-2">
                        <Input
                           id="custom-action"
                           placeholder="Contoh: export"
                           value={customAction}
                           aria-invalid={!!errors.custom}
                           onChange={(event) => {
                              setCustomAction(event.target.value);
                              setErrors((current) => ({ ...current, custom: undefined }));
                           }}
                           onKeyDown={(event) => {
                              // Enter di input ini menambah action, bukan submit form
                              if (event.key === "Enter") {
                                 event.preventDefault();
                                 addCustomAction();
                              }
                           }}
                        />
                        <Button type="button" variant="outline" onClick={addCustomAction}>
                           <Plus />
                           Tambah
                        </Button>
                     </div>
                     {errors.custom && <FieldError>{errors.custom}</FieldError>}
                  </Field>

                  {removedActions.length > 0 && (
                     <p className="rounded-md border border-destructive/30 bg-destructive/5 px-3 py-2 text-sm text-destructive">
                        Action <strong>{removedActions.join(", ")}</strong> akan dihapus beserta centang permission-nya di semua role.
                     </p>
                  )}

                  <DialogFooter>
                     <DialogClose asChild>
                        <Button type="button" variant="outline">Batal</Button>
                     </DialogClose>
                     <Button type="submit" disabled={processing}>{submitLabel}</Button>
                  </DialogFooter>
               </FieldGroup>
            </form>
         </DialogContent>
      </Dialog>
   );
}
