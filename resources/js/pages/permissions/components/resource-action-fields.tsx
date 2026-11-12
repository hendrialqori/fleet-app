import { useState } from "react";
import { Plus } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Field, FieldError, FieldLabel, FieldLegend, FieldSet } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { customActionSchema } from "../schema/resource";

type ResourceActionFieldsProps = {
   // Semua action yang bisa dipilih (CRUD + action custom)
   options: string[];
   selected: ReadonlySet<string>;
   error?: string;
   onToggle: (action: string, checked: boolean) => void;
   onAddOption: (action: string) => void;
};

// Pilihan action + input action custom, dipakai dialog tambah & edit resource
export function ResourceActionFields({ options, selected, error, onToggle, onAddOption }: ResourceActionFieldsProps) {
   const [customAction, setCustomAction] = useState("");
   const [customError, setCustomError] = useState<string | null>(null);

   const addCustomAction = () => {
      const result = customActionSchema(options).safeParse(customAction);
      if (!result.success) return setCustomError(result.error.issues[0].message);
      onAddOption(customAction);
      setCustomAction("");
   };

   return (
      <>
         <FieldSet data-invalid={!!error}>
            <FieldLegend variant="label">Action</FieldLegend>
            <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
               {options.map((action) => (
                  <label key={action} className="flex cursor-pointer items-center gap-2 text-sm">
                     <Checkbox checked={selected.has(action)} onCheckedChange={(checked) => onToggle(action, checked === true)} />
                     {action}
                  </label>
               ))}
            </div>
            {error && <FieldError>{error}</FieldError>}
         </FieldSet>

         <Field data-invalid={!!customError}>
            <FieldLabel htmlFor="custom-action">Action lain</FieldLabel>
            <div className="flex gap-2">
               <Input
                  id="custom-action"
                  placeholder="Contoh: export"
                  value={customAction}
                  aria-invalid={!!customError}
                  onChange={(event) => {
                     setCustomAction(event.target.value);
                     setCustomError(null);
                  }}
                  onKeyDown={(event) => {
                     // Enter di input ini menambah action, bukan submit form
                     if (event.key === "Enter") {
                        event.preventDefault();
                        addCustomAction();
                     }
                  }}
               />
               <Button type="button" variant="outline" onClick={addCustomAction}>
                  <Plus />
                  Tambah
               </Button>
            </div>
            {customError && <FieldError>{customError}</FieldError>}
         </Field>
      </>
   );
}
