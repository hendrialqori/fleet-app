import { useState } from "react";
import { router } from "@inertiajs/react";
import { LoaderCircle } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { useFormErrors } from "@/hooks/use-form-errors";
import type { Role } from "@/types/rbac";
import { IDENTIFIER_HINT } from "../schema/identifier";
import { roleSchema } from "../schema/role";

type EditRoleDialogProps = {
   role: Role;
   open: boolean;
   onOpenChange: (open: boolean) => void;
};

// PUT /roles/{role}. Isi form diambil dari role saat dipasang; halaman memasang ulang (key) setiap dialog dibuka.
export function EditRoleDialog({ role, open, onOpenChange }: EditRoleDialogProps) {
   const [name, setName] = useState(role.name);
   const [description, setDescription] = useState(role.description ?? "");
   const f = useFormErrors<"name" | "description">();

   const handleSubmit = (event: React.FormEvent) => {
      event.preventDefault();
      const values = f.validate(roleSchema, { name, description });
      if (!values) return;

      const helpers = f.helpers(() => onOpenChange(false));
      router.put(route("roles.update", role.id), values, {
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
               <DialogTitle>Edit Role</DialogTitle>
               <DialogDescription>Ubah nama dan deskripsi role</DialogDescription>
            </DialogHeader>
            <form onSubmit={handleSubmit}>
               <FieldGroup>
                  <Field data-invalid={!!f.errors.name}>
                     <FieldLabel htmlFor="role-name">Nama Role</FieldLabel>
                     <Input
                        id="role-name"
                        placeholder="Contoh: admin-gudang"
                        value={name}
                        aria-invalid={!!f.errors.name}
                        onChange={(event) => {
                           setName(event.target.value);
                           f.clearError("name");
                        }}
                        autoFocus
                     />
                     {f.errors.name ? <FieldError>{f.errors.name}</FieldError> : <FieldDescription>{IDENTIFIER_HINT}</FieldDescription>}
                  </Field>
                  <Field data-invalid={!!f.errors.description}>
                     <FieldLabel htmlFor="role-description">Deskripsi</FieldLabel>
                     <Textarea
                        id="role-description"
                        placeholder="Contoh: Mengelola data fleet di gudang"
                        value={description}
                        aria-invalid={!!f.errors.description}
                        onChange={(event) => {
                           setDescription(event.target.value);
                           f.clearError("description");
                        }}
                     />
                     {f.errors.description && <FieldError>{f.errors.description}</FieldError>}
                  </Field>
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
