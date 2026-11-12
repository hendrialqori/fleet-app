import { Check, X } from "lucide-react";
import { cn } from "cn";
import { PASSWORD_RULES, passwordStrength, type PasswordStrength } from "../schema/user";

const LEVELS: Record<Exclude<PasswordStrength, null>, { label: string; bars: number; color: string; text: string }> = {
   weak: { label: "Weak", bars: 1, color: "bg-red-500", text: "text-red-600" },
   medium: { label: "Medium", bars: 2, color: "bg-amber-500", text: "text-amber-600" },
   strong: { label: "Strong", bars: 3, color: "bg-green-600", text: "text-green-600" },
};

// Indikator kekuatan password + checklist poin yang sudah/belum terpenuhi
export function PasswordStrengthMeter({ password }: { password: string }) {
   const strength = passwordStrength(password);
   const level = strength ? LEVELS[strength] : null;

   return (
      <div className="flex flex-col gap-2" aria-live="polite">
         <div className="flex items-center gap-2">
            <div className="grid flex-1 grid-cols-3 gap-1">
               {[1, 2, 3].map((bar) => (
                  <div key={bar} className={cn("h-1.5 rounded-full bg-muted", level && bar <= level.bars && level.color)} />
               ))}
            </div>
            <span className={cn("w-16 text-right text-xs font-medium", level ? level.text : "text-muted-foreground")}>
               {level?.label ?? "Belum memenuhi"}
            </span>
         </div>
         <ul className="flex flex-col gap-1 text-xs">
            {PASSWORD_RULES.map((rule) => {
               const passed = rule.test(password);
               return (
                  <li key={rule.key} className={cn("flex items-center gap-1.5", passed ? "text-green-600" : "text-muted-foreground")}>
                     {passed ? <Check className="size-3.5" /> : <X className="size-3.5" />}
                     {rule.label}
                  </li>
               );
            })}
         </ul>
      </div>
   );
}
