import { useState } from "react";
import { Button } from "@/components/ui/button";
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { FieldGroup } from "@/components/ui/field";
import { useFormErrors } from "@/hooks/use-form-errors";
import type { Role, SubmitHelpers } from "@/types/rbac";
import { createUserSchema, USER_ERROR_MAP, type UserFormField, type UserFormValues } from "../schema/user";
import { errorFieldOf, UserFormFields, type UserFields } from "./user-form-fields";
import { LoaderCircle } from "lucide-react";

type CreateUserDialogProps = {
   roles: Role[];
   open: boolean;
   onOpenChange: (open: boolean) => void;
   onSubmit: (values: UserFormValues, helpers: SubmitHelpers) => void;
};

// Halaman memasang ulang komponen (key) setiap dialog dibuka agar form selalu kosong
export function CreateUserDialog({ roles, open, onOpenChange, onSubmit }: CreateUserDialogProps) {
   const [values, setValues] = useState<UserFields>({ name: "", email: "", password: "", roleIds: new Set() });
   const f = useFormErrors<UserFormField>({ map: USER_ERROR_MAP });

   const handleChange = <K extends keyof UserFields>(field: K, value: UserFields[K]) => {
      setValues((current) => ({ ...current, [field]: value }));
      f.clearError(errorFieldOf(field));
   };

   const handleSubmit = (event: React.FormEvent) => {
      event.preventDefault();
      // Hasil parse sudah dirapikan (nama di-trim, email huruf kecil)
      const parsed = f.validate(createUserSchema, { ...values, roleIds: [...values.roleIds] });
      if (!parsed) return;
      onSubmit(parsed, f.helpers(() => onOpenChange(false)));
   };

   return (
      <Dialog open={open} onOpenChange={onOpenChange}>
         <DialogContent>
            <DialogHeader>
               <DialogTitle>Tambah User</DialogTitle>
               <DialogDescription>Buat akun baru dan tentukan role-nya</DialogDescription>
            </DialogHeader>
            <form onSubmit={handleSubmit} noValidate>
               <FieldGroup>
                  <UserFormFields values={values} errors={f.errors} roles={roles} passwordPlaceholder="Masukkan password" onChange={handleChange} />
                  <DialogFooter>
                     <DialogClose asChild>
                        <Button type="button" variant="outline">Batal</Button>
                     </DialogClose>
                     <Button type="submit" disabled={f.processing}>
                        {f.processing && <LoaderCircle className=" h-4 w-4 animate-spin" />}
                        <span>Tambah</span>
                     </Button>

                  </DialogFooter>
               </FieldGroup>
            </form>
         </DialogContent>
      </Dialog>
   );
}
