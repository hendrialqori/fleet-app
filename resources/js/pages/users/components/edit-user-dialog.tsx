import { useState } from "react";
import { Button } from "@/components/ui/button";
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { FieldGroup } from "@/components/ui/field";
import { useFormErrors } from "@/hooks/use-form-errors";
import type { Role, SubmitHelpers, User } from "@/types/rbac";
import { updateUserSchema, USER_ERROR_MAP, type UserFormField, type UserFormValues } from "../schema/user";
import { errorFieldOf, UserFormFields, type UserFields } from "./user-form-fields";
import { Loader, LoaderCircle } from "lucide-react";

type EditUserDialogProps = {
   user: User;
   roles: Role[];
   open: boolean;
   onOpenChange: (open: boolean) => void;
   onSubmit: (values: UserFormValues, helpers: SubmitHelpers) => void;
};

// Isi form diambil dari user saat komponen dipasang; halaman memasang ulang (key) setiap dialog dibuka
export function EditUserDialog({ user, roles, open, onOpenChange, onSubmit }: EditUserDialogProps) {
   const [values, setValues] = useState<UserFields>({
      name: user.name,
      email: user.email,
      password: "",
      roleIds: new Set(user.role_ids),
   });
   const f = useFormErrors<UserFormField>({ map: USER_ERROR_MAP });

   const handleChange = <K extends keyof UserFields>(field: K, value: UserFields[K]) => {
      setValues((current) => ({ ...current, [field]: value }));
      f.clearError(errorFieldOf(field));
   };

   const handleSubmit = (event: React.FormEvent) => {
      event.preventDefault();
      const parsed = f.validate(updateUserSchema, { ...values, roleIds: [...values.roleIds] });
      if (!parsed) return;
      // Password kosong berarti tidak diubah
      onSubmit({ ...parsed, password: parsed.password || null }, f.helpers(() => onOpenChange(false)));
   };

   return (
      <Dialog open={open} onOpenChange={onOpenChange}>
         <DialogContent>
            <DialogHeader>
               <DialogTitle>Edit User</DialogTitle>
               <DialogDescription>Ubah data akun dan role user</DialogDescription>
            </DialogHeader>
            <form onSubmit={handleSubmit} noValidate>
               <FieldGroup>
                  <UserFormFields
                     values={values}
                     errors={f.errors}
                     roles={roles}
                     passwordPlaceholder="Kosongkan jika tidak diubah"
                     onChange={handleChange}
                  />
                  <DialogFooter>
                     <DialogClose asChild>
                        <Button type="button" variant="outline">Batal</Button>
                     </DialogClose>
                     <Button type="submit" disabled={f.processing}>
                        {f.processing && <LoaderCircle className=" h-4 w-4 animate-spin" />}
                        <span>Simpan</span>
                     </Button>
                  </DialogFooter>
               </FieldGroup>
            </form>
         </DialogContent>
      </Dialog>
   );
}
