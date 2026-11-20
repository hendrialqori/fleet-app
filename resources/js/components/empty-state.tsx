import { Search, type LucideIcon } from 'lucide-react';

import { Button } from '@/components/ui/button';

type EmptyStateProps = {
    title: string;
    description?: string;
    // Ikon di dalam lingkaran; default kaca pembesar (hasil pencarian/filter kosong)
    icon?: LucideIcon;
    // Tombol opsional, contoh "Reset filter"
    action?: { label: string; onClick: () => void };
};

// Tampilan saat tabel kosong, baik karena belum ada data maupun karena filter
export function EmptyState({ title, description, icon: Icon = Search, action }: EmptyStateProps) {
    return (
        <div className="flex flex-col items-center gap-2 px-6 py-14 text-center">
            <div className="bg-muted text-muted-foreground mb-1 flex size-12 items-center justify-center rounded-full">
                <Icon className="size-5" aria-hidden />
            </div>
            <p className="font-heading font-medium">{title}</p>
            {description && <p className="text-muted-foreground text-sm">{description}</p>}
            {action && (
                <Button type="button" variant="outline" className="mt-2" onClick={action.onClick}>
                    {action.label}
                </Button>
            )}
        </div>
    );
}
