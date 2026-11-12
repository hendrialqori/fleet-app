import { useState } from "react";
import type { z } from "zod";
import { issueMessages } from "@/lib/validation";
import type { SubmitHelpers } from "@/types/rbac";

type Options<Field extends string> = {
   // Petakan key error (dari zod atau server) ke nama field form, contoh { role_ids: "roles" }
   map?: Record<string, Field>;
};

/**
 * State error & processing sebuah form: validasi zod di browser dan error validasi dari server.
 *
 * @example
 * const form = useFormErrors<"name" | "roles">({ map: { roleIds: "roles", role_ids: "roles" } });
 * const values = form.validate(schema, input);
 * if (values) onSubmit(values, form.helpers(() => onOpenChange(false)));
 */
export function useFormErrors<Field extends string>({ map = {} }: Options<Field> = {}) {
   const [errors, setErrorState] = useState<Partial<Record<Field, string>>>({});
   const [processing, setProcessing] = useState(false);

   // Key bertitik dari server ("role_ids.0") dibaca sebagai segmen pertamanya ("role_ids")
   const toField = (key: string) => {
      const base = key.split(".")[0];
      return (map[base] ?? base) as Field;
   };

   const setErrors = (raw: Record<string, string | undefined>) => {
      const next: Partial<Record<Field, string>> = {};
      for (const [key, message] of Object.entries(raw)) {
         if (message) next[toField(key)] ??= message;
      }
      setErrorState(next);
   };

   const setError = (field: Field, message: string) => setErrorState((current) => ({ ...current, [field]: message }));

   const clearError = (field: Field) => setErrorState((current) => ({ ...current, [field]: undefined }));

   const reset = () => {
      setErrorState({});
      setProcessing(false);
   };

   /** Validasi dengan schema zod; kembalikan data hasil parse, atau null (error otomatis di-set) */
   const validate = <T extends z.ZodType>(schema: T, data: unknown): z.output<T> | null => {
      const result = schema.safeParse(data);
      if (result.success) return result.data;
      setErrors(issueMessages(result.error));
      return null;
   };

   /** Tandai form sedang diproses dan buat helper submit untuk halaman (tutup dialog / tampilkan error server) */
   const helpers = (onSuccess: () => void): SubmitHelpers => {
      setProcessing(true);
      return {
         close: () => {
            setProcessing(false);
            onSuccess();
         },
         setErrors: (server) => {
            setProcessing(false);
            setErrors(server);
         },
      };
   };

   return { errors, processing, setError, clearError, reset, validate, helpers };
}
