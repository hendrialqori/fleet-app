import { z } from "zod";
import { identifier } from "./identifier";

// Aturan sama dengan App\Http\Requests\Rbac\PermissionResourceRequest; nama yang sudah dipakai dicek di server.
export const resourceSchema = z.object({
   resource: identifier("Nama resource"),
   actions: z.array(z.string()).min(1, "Pilih minimal satu action"),
});

export type ResourceFormValues = z.output<typeof resourceSchema>;

/** Action custom yang ditambahkan di form resource; `existing` = action yang sudah ada di pilihan */
export const customActionSchema = (existing: string[]) =>
   identifier("Action").refine((action) => !existing.includes(action), "Action sudah ada");
