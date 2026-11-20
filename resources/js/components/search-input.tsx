import { Search } from 'lucide-react';

import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

type SearchInputProps = {
    id: string;
    // Label untuk pembaca layar, contoh "Cari user"
    label: string;
    placeholder: string;
    value: string;
    onChange: (value: string) => void;
    className?: string;
};

// Input pencarian dengan ikon kaca pembesar, dipakai di toolbar tabel
export function SearchInput({ id, label, placeholder, value, onChange, className }: SearchInputProps) {
    return (
        <div className={cn('relative w-full sm:w-60', className)}>
            <Label htmlFor={id} className="sr-only">
                {label}
            </Label>
            <Search aria-hidden className="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2" />
            <Input
                id={id}
                type="search"
                placeholder={placeholder}
                autoComplete="off"
                className="bg-white pl-9"
                value={value}
                onChange={(event) => onChange(event.target.value)}
            />
        </div>
    );
}
