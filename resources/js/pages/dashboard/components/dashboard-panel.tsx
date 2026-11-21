import type { LucideIcon } from 'lucide-react';

import { cn } from '@/lib/utils';

// Warna ikon dashboard; setiap arti memakai warna yang sama di kartu, panel, dan baris daftar
export type DashboardTone = 'blue' | 'amber' | 'emerald' | 'violet' | 'rose' | 'indigo' | 'orange';

const TONE_CLASSES: Record<DashboardTone, string> = {
    blue: 'bg-blue-50 text-blue-600',
    amber: 'bg-amber-50 text-amber-600',
    emerald: 'bg-emerald-50 text-emerald-600',
    violet: 'bg-violet-50 text-violet-600',
    rose: 'bg-rose-50 text-rose-600',
    indigo: 'bg-indigo-50 text-indigo-600',
    orange: 'bg-orange-50 text-orange-600',
};

type IconChipProps = {
    icon: LucideIcon;
    tone: DashboardTone;
    size?: 'sm' | 'md';
    className?: string;
};

// Ikon berwarna di dalam kotak bersudut tumpul
export function IconChip({ icon: Icon, tone, size = 'md', className }: IconChipProps) {
    return (
        <span
            aria-hidden
            className={cn(
                'flex shrink-0 items-center justify-center rounded-xl',
                size === 'md' ? 'size-10' : 'size-8 rounded-lg',
                TONE_CLASSES[tone],
                className,
            )}
        >
            <Icon className={size === 'md' ? 'size-5' : 'size-4'} />
        </span>
    );
}

type DashboardPanelProps = {
    title: string;
    description?: string;
    // Ikon berwarna di kiri judul
    icon?: LucideIcon;
    tone?: DashboardTone;
    // Elemen di kanan judul, contoh pilihan rentang grafik
    action?: React.ReactNode;
    // Teks kecil di bawah panel, contoh "Menampilkan 8 dari 12"
    footer?: React.ReactNode;
    className?: string;
    children: React.ReactNode;
};

// Kotak putih bergaris tepi untuk setiap widget dashboard (gaya sama dengan tabel di halaman daftar)
export function DashboardPanel({ title, description, icon, tone = 'blue', action, footer, className, children }: DashboardPanelProps) {
    return (
        <section aria-label={title} className={cn('flex flex-col overflow-hidden rounded-2xl border border-[#ECECEF] bg-white', className)}>
            <header className="flex items-center justify-between gap-4 border-b border-[#F0F0F2] px-5 py-4">
                <div className="flex min-w-0 items-center gap-3">
                    {icon && <IconChip icon={icon} tone={tone} size="sm" />}
                    <div className="min-w-0">
                        <h2 className="font-heading text-sm font-medium">{title}</h2>
                        {description && <p className="text-muted-foreground text-xs">{description}</p>}
                    </div>
                </div>
                {action}
            </header>
            <div className="flex-1">{children}</div>
            {footer && <footer className="text-muted-foreground border-t border-[#F0F0F2] px-5 py-3 text-xs">{footer}</footer>}
        </section>
    );
}

// Teks saat daftar di panel kosong
export function PanelEmpty({ children }: { children: React.ReactNode }) {
    return <p className="text-muted-foreground px-5 py-10 text-center text-sm">{children}</p>;
}
