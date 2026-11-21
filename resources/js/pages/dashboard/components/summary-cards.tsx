import { ClipboardCheck, Fuel, ImageOff, Truck, type LucideIcon } from 'lucide-react';

import type { LogSummary } from '@/types/dashboard';

type SummaryCard = {
    label: string;
    value: React.ReactNode;
    caption: string;
    icon: LucideIcon;
};

// Empat kartu ringkasan log hari ini
export function SummaryCards({ summary }: { summary: LogSummary['summary'] }) {
    const cards: SummaryCard[] = [
        { label: 'Log masuk', value: summary.logged, caption: 'Pengemudi mengisi log hari ini', icon: ClipboardCheck },
        { label: 'Belum lengkap', value: summary.incomplete, caption: 'Log hari ini dengan foto wajib kurang', icon: ImageOff },
        { label: 'Isi BBM', value: summary.refueled, caption: 'Log hari ini dengan nota BBM', icon: Fuel },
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
        },
    ];

    return (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {cards.map((card) => (
                <section key={card.label} aria-label={card.label} className="rounded-2xl border border-[#ECECEF] bg-white px-5 py-4">
                    <div className="text-muted-foreground flex items-center justify-between text-sm">
                        {card.label}
                        <card.icon className="size-4" aria-hidden />
                    </div>
                    <p className="font-heading mt-2 text-2xl font-medium">{card.value}</p>
                    <p className="text-muted-foreground text-xs">{card.caption}</p>
                </section>
            ))}
        </div>
    );
}
