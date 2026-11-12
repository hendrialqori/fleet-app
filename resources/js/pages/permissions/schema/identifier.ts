import { z } from "zod";

// Nama role, resource dan action: huruf kecil tanpa spasi; angka, "-" dan "_" boleh dipakai sebagai pemisah.
// Aturan sama dengan PermissionResourceRequest::IDENTIFIER_PATTERN di server.
export const identifier = (label: string) =>
   z
      .string()
      .min(1, `${label} wajib diisi`)
      .refine((value) => !/\s/.test(value), `${label} tidak boleh mengandung spasi`)
      .refine((value) => !/[A-Z]/.test(value), `${label} harus huruf kecil semua`)
      .regex(/^[a-z0-9_-]*$/, `${label} hanya boleh berisi huruf kecil, angka, - atau _`);

export const IDENTIFIER_HINT = "Huruf kecil tanpa spasi, gunakan - atau _ sebagai pemisah";
