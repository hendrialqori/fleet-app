import { z } from "zod";
import { isStrongPassword, PASSWORD_NOT_STRONG } from "@/lib/password";

// Aturan sama dengan App\Http\Requests\Rbac\UserRequest; email yang sudah dipakai dicek di server.
// Aturan password ada di lib/password.ts (dipakai juga Pengaturan > Profil).

const name = z.string().trim().min(1, "Nama wajib diisi");
const email = z.string().trim().toLowerCase().min(1, "Email wajib diisi").pipe(z.email("Format email tidak valid"));
const roleIds = z.array(z.number()).min(1, "Pilih minimal satu role");

export const createUserSchema = z.object({
   name,
   email,
   password: z.string().min(1, "Password wajib diisi").refine(isStrongPassword, PASSWORD_NOT_STRONG),
   roleIds,
});

// Saat edit, password boleh kosong (tidak diubah); jika diisi, wajib memenuhi semua poin
export const updateUserSchema = z.object({
   name,
   email,
   password: z.string().refine((value) => !value || isStrongPassword(value), PASSWORD_NOT_STRONG),
   roleIds,
});

export type UserFormValues = {
   name: string;
   email: string;
   // null saat edit tanpa mengganti password
   password: string | null;
   roleIds: number[];
};

// Field form yang bisa menampilkan error (key zod "roleIds" & server "role_ids" dipetakan ke "roles")
export type UserFormField = "name" | "email" | "password" | "roles";
export const USER_ERROR_MAP: Record<string, UserFormField> = { roleIds: "roles", role_ids: "roles" };
