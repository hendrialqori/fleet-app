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

type CreateRoleDialogProps = {
   open: boolean;
   onOpenChange: (open: boolean) => void;
   // Dipanggil dengan role yang baru dibuat agar halaman bisa langsung memilihnya
   onCreated: (role: Role) => void;
};

// POST /roles. Halaman memasang ulang komponen (key) setiap dialog dibuka agar form selalu kosong.
export function CreateRoleDialog({ open, onOpenChange, onCreated }: CreateRoleDialogProps) {
   const [name, setName] = useState("");
   const [description, setDescription] = useState("");
   const f = useFormErrors<"name" | "description">();

   const handleSubmit = (event: React.FormEvent) => {
      event.preventDefault();
      const values = f.validate(roleSchema, { name, description });
      if (!values) return;

      const helpers = f.helpers(() => onOpenChange(false));
      router.post(route("roles.store"), values, {
         preserveScroll: true,
         preserveState: true,
         onSuccess: (page) => {
            helpers.close();
            const created = (page.props.roles as Role[]).find((role) => role.name === values.name);
            if (created) onCreated(created);
         },
         onError: helpers.setErrors,
      });
   };

   return (
      <Dialog open={open} onOpenChange={onOpenChange}>
         <DialogContent>
            <DialogHeader>
               <DialogTitle>Tambah Role</DialogTitle>
               <DialogDescription>Buat role baru, lalu atur permission-nya di tabel permission</DialogDescription>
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
                        Tambah
                     </Button>
                  </DialogFooter>
               </FieldGroup>
            </form>
         </DialogContent>
      </Dialog>
   );
}
