import { ClipboardCheck, Fuel, ImageOff, Truck, type LucideIcon } from 'lucide-react';

import type { LogSummary } from '@/types/dashboard';
import { IconChip, type DashboardTone } from './dashboard-panel';

type SummaryCard = {
    label: string;
    value: React.ReactNode;
    caption: string;
    icon: LucideIcon;
    tone: DashboardTone;
};

// Empat kartu ringkasan log hari ini, masing-masing dengan ikon berwarna sesuai artinya
export function SummaryCards({ summary }: { summary: LogSummary['summary'] }) {
    const cards: SummaryCard[] = [
        { label: 'Log masuk', value: summary.logged, caption: 'Pengemudi mengisi log hari ini', icon: ClipboardCheck, tone: 'blue' },
        { label: 'Belum lengkap', value: summary.incomplete, caption: 'Log hari ini dengan foto wajib kurang', icon: ImageOff, tone: 'amber' },
        { label: 'Isi BBM', value: summary.refueled, caption: 'Log hari ini dengan nota BBM', icon: Fuel, tone: 'emerald' },
        {
            label: 'Kendaraan terpakai',
            value: (
                <>
                    {summary.vehicles_used}
                    <span className="text-muted-foreground text-base font-normal">/{summary.vehicles_total}</span>
                </>
            ),
            caption: 'Kendaraan dipakai hari ini',
            icon: Truck,
            tone: 'violet',
        },
    ];

    return (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {cards.map((card) => (
                <section
                    key={card.label}
                    aria-label={card.label}
                    className="flex items-start gap-4 rounded-2xl border border-[#ECECEF] bg-white px-5 py-4 transition-shadow hover:shadow-sm"
                >
                    <IconChip icon={card.icon} tone={card.tone} />
                    <div className="min-w-0">
                        <p className="text-muted-foreground text-sm">{card.label}</p>
                        <p className="font-heading text-2xl font-medium">{card.value}</p>
                        <p className="text-muted-foreground text-xs">{card.caption}</p>
                    </div>
                </section>
            ))}
        </div>
    );
}
