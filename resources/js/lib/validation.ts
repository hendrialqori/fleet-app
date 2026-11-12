import type { z } from "zod";

/**
 * Pesan error pertama per field dari hasil validasi zod.
 * Key diambil dari segmen pertama path, contoh ["roleIds", 0] -> "roleIds".
 */
export function issueMessages(error: z.ZodError): Record<string, string> {
   const errors: Record<string, string> = {};
   for (const issue of error.issues) {
      const key = String(issue.path[0] ?? "");
      errors[key] ??= issue.message;
   }
   return errors;
}

/**
 * Validasi data dengan schema zod; hasilnya pesan error pertama per field (kosong jika valid).
 */
export function fieldErrors<T extends z.ZodType>(schema: T, data: unknown): Record<string, string> {
   const result = schema.safeParse(data);
   return result.success ? {} : issueMessages(result.error);
}
