import { PasswordInput } from "@/components/password-input";
import { Checkbox } from "@/components/ui/checkbox";
import { Field, FieldDescription, FieldError, FieldLabel, FieldLegend, FieldSet } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import type { Role } from "@/types/rbac";
import { MIN_PASSWORD, type UserFormField } from "../schema/user";
import { PasswordStrengthMeter } from "./password-strength";

export type UserFields = {
   name: string;
   email: string;
   password: string;
   roleIds: Set<number>;
};

type UserFormFieldsProps = {
   values: UserFields;
   errors: Partial<Record<UserFormField, string>>;
   roles: Role[];
   passwordPlaceholder: string;
   onChange: <K extends keyof UserFields>(field: K, value: UserFields[K]) => void;
};

// Isi form user yang sama untuk dialog tambah dan edit (tanpa state sendiri)
export function UserFormFields({ values, errors, roles, passwordPlaceholder, onChange }: UserFormFieldsProps) {
   const toggleRole = (roleId: number, checked: boolean) => {
      const next = new Set(values.roleIds);
      if (checked) next.add(roleId);
      else next.delete(roleId);
      onChange("roleIds", next);
   };

   return (
      <>
         <Field data-invalid={!!errors.name}>
            <FieldLabel htmlFor="user-name">Nama test</FieldLabel>
            <Input
               id="user-name"
               placeholder="Contoh: Andi Saputra"
               value={values.name}
               aria-invalid={!!errors.name}
               onChange={(event) => onChange("name", event.target.value)}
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
               value={values.email}
               aria-invalid={!!errors.email}
               onChange={(event) => onChange("email", event.target.value)}
            />
            {errors.email && <FieldError>{errors.email}</FieldError>}
         </Field>
         <Field data-invalid={!!errors.password}>
            <FieldLabel htmlFor="user-password">Password</FieldLabel>
            <PasswordInput
               id="user-password"
               placeholder={passwordPlaceholder}
               autoComplete="new-password"
               value={values.password}
               aria-invalid={!!errors.password}
               onChange={(event) => onChange("password", event.target.value)}
            />
            {errors.password && <FieldError>{errors.password}</FieldError>}
            {/* Indikator kekuatan muncul saat password diketik */}
            <PasswordStrengthMeter password={values.password} />
         </Field>
         <FieldSet data-invalid={!!errors.roles}>
            <FieldLegend variant="label">Role</FieldLegend>
            <div className="grid grid-cols-2 gap-2">
               {roles.map((role) => (
                  <label key={role.id} className="flex cursor-pointer items-center gap-2 text-sm">
                     <Checkbox checked={values.roleIds.has(role.id)} onCheckedChange={(checked) => toggleRole(role.id, checked === true)} />
                     {role.name}
                  </label>
               ))}
            </div>
            {errors.roles && <FieldError>{errors.roles}</FieldError>}
         </FieldSet>
      </>
   );
}

// Field state ke key error form ("roleIds" ditampilkan di "roles")
export const errorFieldOf = (field: keyof UserFields): UserFormField => (field === "roleIds" ? "roles" : field);
