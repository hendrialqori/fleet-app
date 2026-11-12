import { z } from "zod";
import { identifier } from "./identifier";

// Aturan sama dengan App\Http\Requests\Rbac\RoleRequest; nama yang sudah dipakai dicek di server.
export const roleSchema = z.object({
   name: identifier("Nama role"),
   description: z.string().trim(),
});

export type RoleFormValues = z.output<typeof roleSchema>;
