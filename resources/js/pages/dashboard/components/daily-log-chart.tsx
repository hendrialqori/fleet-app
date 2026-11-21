import { format, parseISO } from 'date-fns';
import { id } from 'date-fns/locale';
import { ChartColumn } from 'lucide-react';
import { useState } from 'react';

import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import type { DailyLogCount } from '@/types/dashboard';
import { DashboardPanel } from './dashboard-panel';

type ChartRange = '7' | '30';

const COMPLETE_COLOR = 'bg-emerald-500';
const INCOMPLETE_COLOR = 'bg-amber-500';

// Grafik batang bertumpuk jumlah log per hari (lengkap & belum lengkap), 7 atau 30 hari terakhir
export function DailyLogChart({ daily, className }: { daily: DailyLogCount[]; className?: string }) {
    const [range, setRange] = useState<ChartRange>('7');
    const days = daily.slice(-Number(range));
    const max = Math.max(1, ...days.map((day) => day.complete + day.incomplete));
    const total = days.reduce((sum, day) => sum + day.complete + day.incomplete, 0);

    // 30 hari terlalu rapat untuk semua label, jadi hanya tiap 5 hari (dihitung dari hari ini)
    const showLabel = (index: number) => range === '7' || (days.length - 1 - index) % 5 === 0;

    return (
        <DashboardPanel
            title="Log harian"
            icon={ChartColumn}
            tone="blue"
            description={`${total} log dalam ${range} hari terakhir`}
            className={className}
            action={
                <Tabs value={range} onValueChange={(value) => setRange(value as ChartRange)}>
                    <TabsList aria-label="Rentang grafik">
                        <TabsTrigger value="7">7 hari</TabsTrigger>
                        <TabsTrigger value="30">30 hari</TabsTrigger>
                    </TabsList>
                </Tabs>
            }
        >
            <div className="px-5 pt-5 pb-4">
                <TooltipProvider>
                    <div className="flex h-48 items-end gap-1 sm:gap-2">
                        {days.map((day) => {
                            const dayTotal = day.complete + day.incomplete;
                            const label = format(parseISO(day.date), 'EEEE, d MMM', { locale: id });

                            return (
                                <Tooltip key={day.date}>
                                    <TooltipTrigger asChild>
                                        <div
                                            className="flex h-full flex-1 flex-col justify-end rounded-sm hover:bg-[#F7F7F8]"
                                            aria-label={`${label}: ${day.complete} lengkap, ${day.incomplete} belum lengkap`}
                                        >
                                            <div
                                                className="flex flex-col overflow-hidden rounded-sm"
                                                style={{ height: `${(dayTotal / max) * 100}%` }}
                                            >
                                                <div className={INCOMPLETE_COLOR} style={{ flexGrow: day.incomplete }} />
                                                <div className={COMPLETE_COLOR} style={{ flexGrow: day.complete }} />
                                            </div>
                                        </div>
                                    </TooltipTrigger>
                                    <TooltipContent>
                                        <p className="font-medium">{label}</p>
                                        <p>Lengkap: {day.complete}</p>
                                        <p>Belum lengkap: {day.incomplete}</p>
                                    </TooltipContent>
                                </Tooltip>
                            );
                        })}
                    </div>
                </TooltipProvider>
                <div className="text-muted-foreground mt-2 flex gap-1 text-[11px] sm:gap-2">
                    {days.map((day, index) => (
                        <span key={day.date} className="flex-1 text-center whitespace-nowrap">
                            {showLabel(index) ? format(parseISO(day.date), range === '7' ? 'EEE d' : 'd/M', { locale: id }) : ''}
                        </span>
                    ))}
                </div>
                <div className="text-muted-foreground mt-4 flex gap-4 text-xs">
                    <span className="flex items-center gap-1.5">
                        <span aria-hidden className={`size-2.5 rounded-sm ${COMPLETE_COLOR}`} />
                        Lengkap
                    </span>
                    <span className="flex items-center gap-1.5">
                        <span aria-hidden className={`size-2.5 rounded-sm ${INCOMPLETE_COLOR}`} />
                        Belum lengkap
                    </span>
                </div>
            </div>
        </DashboardPanel>
    );
}
