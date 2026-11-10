import { useState } from "react";
import { PasswordInput } from "@/components/password-input";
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
import type { Role, SubmitHelpers, User } from "@/types/rbac";

export type UserFormValues = {
   name: string;
   email: string;
   // null saat edit tanpa mengganti password
   password: string | null;
   roleIds: number[];
};

type UserFormDialogProps = {
   // Diisi saat edit; kosong saat tambah
   user?: User;
   users: User[];
   roles: Role[];
   // Pakai trigger (tombol pembuka) atau kendalikan dari luar lewat open/onOpenChange
   trigger?: React.ReactNode;
   open?: boolean;
   onOpenChange?: (open: boolean) => void;
   title: string;
   description: string;
   submitLabel: string;
   onSubmit: (values: UserFormValues, helpers: SubmitHelpers) => void;
};

type Errors = Partial<Record<"name" | "email" | "password" | "roles", string>>;

const MIN_PASSWORD = 8;
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export function UserFormDialog({ user, users, roles, trigger, open, onOpenChange, title, description, submitLabel, onSubmit }: UserFormDialogProps) {
   const isEdit = !!user;
   const [internalOpen, setInternalOpen] = useState(false);
   // Nilai awal dari props; mode terkontrol memasang ulang komponen (key) untuk tiap user
   const [name, setName] = useState(user?.name ?? "");
   const [email, setEmail] = useState(user?.email ?? "");
   const [password, setPassword] = useState("");
   const [roleIds, setRoleIds] = useState<Set<number>>(() => new Set(user?.role_ids ?? []));
   const [errors, setErrors] = useState<Errors>({});
   const [processing, setProcessing] = useState(false);

   const isOpen = open ?? internalOpen;
   const setOpen = (value: boolean) => {
      setInternalOpen(value);
      onOpenChange?.(value);
   };

   const handleOpenChange = (value: boolean) => {
      setOpen(value);
      if (value) {
         setName(user?.name ?? "");
         setEmail(user?.email ?? "");
         setPassword("");
         setRoleIds(new Set(user?.role_ids ?? []));
         setErrors({});
      }
   };

   const clearError = (key: keyof Errors) => setErrors((current) => ({ ...current, [key]: undefined }));

   const toggleRole = (roleId: number, checked: boolean) => {
      setRoleIds((current) => {
         const next = new Set(current);
         if (checked) next.add(roleId);
         else next.delete(roleId);
         return next;
      });
      clearError("roles");
   };

   const handleSubmit = (event: React.FormEvent) => {
      event.preventDefault();
      const trimmedName = name.trim();
      const trimmedEmail = email.trim().toLowerCase();
      const next: Errors = {};

      if (!trimmedName) next.name = "Nama wajib diisi";
      if (!trimmedEmail) next.email = "Email wajib diisi";
      else if (!EMAIL_PATTERN.test(trimmedEmail)) next.email = "Format email tidak valid";
      else if (users.some((item) => item.id !== user?.id && item.email.toLowerCase() === trimmedEmail)) next.email = "Email sudah dipakai";
      // Saat edit, password boleh dikosongkan (tidak diubah)
      if (!password && !isEdit) next.password = "Password wajib diisi";
      else if (password && password.length < MIN_PASSWORD) next.password = `Password minimal ${MIN_PASSWORD} karakter`;
      if (roleIds.size === 0) next.roles = "Pilih minimal satu role";

      if (Object.values(next).some(Boolean)) return setErrors(next);
      setProcessing(true);
      onSubmit({ name: trimmedName, email: trimmedEmail, password: password || null, roleIds: [...roleIds] }, {
         close: () => {
            setProcessing(false);
            setOpen(false);
         },
         // Error "role_ids" / "role_ids.N" dari server ditampilkan di bawah pilihan role
         setErrors: (server) => {
            setProcessing(false);
            const rolesError = Object.entries(server).find(([key]) => key.startsWith("role_ids"))?.[1];
            setErrors({ name: server.name, email: server.email, password: server.password, roles: rolesError });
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
            <form onSubmit={handleSubmit} noValidate>
               <FieldGroup>
                  <Field data-invalid={!!errors.name}>
                     <FieldLabel htmlFor="user-name">Nama</FieldLabel>
                     <Input
                        id="user-name"
                        placeholder="Contoh: Andi Saputra"
                        value={name}
                        aria-invalid={!!errors.name}
                        onChange={(event) => {
                           setName(event.target.value);
                           clearError("name");
                        }}
                        autoFocus
                     />
                     {errors.name && <FieldError>{errors.name}</FieldError>}
                  </Field>
                  <Field data-invalid={!!errors.email}>
                     <FieldLabel htmlFor="user-email">Email</FieldLabel>
                     <Input
                        id="user-email"
                        type="email"
                        placeholder="Contoh: andi@pb1.co.id"
                        value={email}
                        aria-invalid={!!errors.email}
                        onChange={(event) => {
                           setEmail(event.target.value);
                           clearError("email");
                        }}
                     />
                     {errors.email && <FieldError>{errors.email}</FieldError>}
                  </Field>
                  <Field data-invalid={!!errors.password}>
                     <FieldLabel htmlFor="user-password">Password</FieldLabel>
                     <PasswordInput
                        id="user-password"
                        placeholder={isEdit ? "Kosongkan jika tidak diubah" : "Masukkan password"}
                        autoComplete="new-password"
                        value={password}
                        aria-invalid={!!errors.password}
                        onChange={(event) => {
                           setPassword(event.target.value);
                           clearError("password");
                        }}
                     />
                     {errors.password ? (
                        <FieldError>{errors.password}</FieldError>
                     ) : (
                        <FieldDescription>Minimal {MIN_PASSWORD} karakter</FieldDescription>
                     )}
                  </Field>
                  <FieldSet data-invalid={!!errors.roles}>
                     <FieldLegend variant="label">Role</FieldLegend>
                     <div className="grid grid-cols-2 gap-2">
                        {roles.map((role) => (
                           <label key={role.id} className="flex cursor-pointer items-center gap-2 text-sm">
                              <Checkbox checked={roleIds.has(role.id)} onCheckedChange={(checked) => toggleRole(role.id, checked === true)} />
                              {role.name}
                           </label>
                        ))}
                     </div>
                     {errors.roles && <FieldError>{errors.roles}</FieldError>}
                  </FieldSet>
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
