import { cn } from '@/lib/utils';

type DashboardPanelProps = {
    title: string;
    description?: string;
    // Elemen di kanan judul, contoh pilihan rentang grafik
    action?: React.ReactNode;
    // Teks kecil di bawah panel, contoh "Menampilkan 8 dari 12"
    footer?: React.ReactNode;
    className?: string;
    children: React.ReactNode;
};

// Kotak putih bergaris tepi untuk setiap widget dashboard (gaya sama dengan tabel di halaman daftar)
export function DashboardPanel({ title, description, action, footer, className, children }: DashboardPanelProps) {
    return (
        <section aria-label={title} className={cn('flex flex-col overflow-hidden rounded-2xl border border-[#ECECEF] bg-white', className)}>
            <header className="flex items-start justify-between gap-4 border-b border-[#F0F0F2] px-5 py-4">
                <div>
                    <h2 className="font-heading text-sm font-medium">{title}</h2>
                    {description && <p className="text-muted-foreground text-xs">{description}</p>}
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
