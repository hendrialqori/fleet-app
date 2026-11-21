import { z } from "zod";

// Aturan sama dengan App\Http\Requests\Rbac\UserRequest; email yang sudah dipakai dicek di server.

export const MIN_PASSWORD = 8;

// ===== Poin kekuatan password: ketiganya wajib terpenuhi agar bisa disimpan =====

export const PASSWORD_RULES = [
   { key: "length", label: `Minimal ${MIN_PASSWORD} karakter`, test: (value: string) => value.length >= MIN_PASSWORD },
   { key: "special", label: "Mengandung karakter spesial (mis. ! @ # $)", test: (value: string) => /[^A-Za-z0-9]/.test(value) },
   { key: "uppercase", label: "Mengandung minimal 1 huruf besar", test: (value: string) => /[A-Z]/.test(value) },
] as const;

const PASSWORD_NOT_STRONG = `Password harus memenuhi semua poin: minimal ${MIN_PASSWORD} karakter, karakter spesial, dan huruf besar`;

export function isStrongPassword(value: string): boolean {
   return PASSWORD_RULES.every((rule) => rule.test(value));
}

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

export type PasswordStrength = "weak" | "medium" | "strong" | null;

const STRENGTH_BY_PASSED: PasswordStrength[] = [null, "weak", "medium", "strong"];

/**
 * Dihitung dari jumlah poin yang terpenuhi (urutan tidak berpengaruh):
 * 1 poin = weak, 2 poin = medium, 3 poin = strong, 0 poin = null.
 */
export function passwordStrength(value: string): PasswordStrength {
   const passed = PASSWORD_RULES.filter((rule) => rule.test(value)).length;
   return STRENGTH_BY_PASSED[passed];
}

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
