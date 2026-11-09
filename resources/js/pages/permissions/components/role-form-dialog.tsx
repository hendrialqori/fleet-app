import { useState } from "react";
import { Button } from "@/components/ui/button";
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
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import type { Role } from "./types";
import { IDENTIFIER_HINT, validateIdentifier } from "./validation";

export type RoleFormValues = {
   name: string;
   description: string;
};

type RoleFormDialogProps = {
   // Dipakai untuk tambah (role kosong) maupun edit (role terisi)
   role?: Role;
   roles: Role[];
   trigger: React.ReactNode;
   title: string;
   description: string;
   submitLabel: string;
   onSubmit: (values: RoleFormValues) => void;
};

export function RoleFormDialog({ role, roles, trigger, title, description, submitLabel, onSubmit }: RoleFormDialogProps) {
   const [open, setOpen] = useState(false);
   const [name, setName] = useState("");
   const [roleDescription, setRoleDescription] = useState("");
   const [error, setError] = useState<string | null>(null);

   // Isi form dengan data role setiap kali dialog dibuka
   const handleOpenChange = (value: boolean) => {
      setOpen(value);
      if (value) {
         setName(role?.name ?? "");
         setRoleDescription(role?.description ?? "");
         setError(null);
      }
   };

   const handleSubmit = (event: React.FormEvent) => {
      event.preventDefault();
      const invalid = validateIdentifier(name, "Nama role");
      if (invalid) return setError(invalid);
      if (roles.some((item) => item.id !== role?.id && item.name === name)) return setError("Nama role sudah dipakai");
      onSubmit({ name, description: roleDescription.trim() });
      setOpen(false);
   };

   return (
      <Dialog open={open} onOpenChange={handleOpenChange}>
         <DialogTrigger asChild>{trigger}</DialogTrigger>
         <DialogContent>
            <DialogHeader>
               <DialogTitle>{title}</DialogTitle>
               <DialogDescription>{description}</DialogDescription>
            </DialogHeader>
            <form onSubmit={handleSubmit}>
               <FieldGroup>
                  <Field data-invalid={!!error}>
                     <FieldLabel htmlFor="role-name">Nama Role</FieldLabel>
                     <Input
                        id="role-name"
                        placeholder="Contoh: admin-gudang"
                        value={name}
                        aria-invalid={!!error}
                        onChange={(event) => {
                           setName(event.target.value);
                           setError(null);
                        }}
                        autoFocus
                     />
                     {error ? <FieldError>{error}</FieldError> : <FieldDescription>{IDENTIFIER_HINT}</FieldDescription>}
                  </Field>
                  <Field>
                     <FieldLabel htmlFor="role-description">Deskripsi</FieldLabel>
                     <Textarea
                        id="role-description"
                        placeholder="Contoh: Mengelola data fleet di gudang"
                        value={roleDescription}
                        onChange={(event) => setRoleDescription(event.target.value)}
                     />
                  </Field>
                  <DialogFooter>
                     <DialogClose asChild>
                        <Button type="button" variant="outline">Batal</Button>
                     </DialogClose>
                     <Button type="submit">{submitLabel}</Button>
                  </DialogFooter>
               </FieldGroup>
            </form>
         </DialogContent>
      </Dialog>
   );
}
