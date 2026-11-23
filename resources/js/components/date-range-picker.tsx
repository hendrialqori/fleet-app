import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { cn } from 'cn';
import { endOfMonth, format, isAfter, isBefore, isSameDay, startOfMonth } from 'date-fns';
import { CalendarIcon, X } from 'lucide-react';
import { useState } from 'react';
import { getDefaultClassNames, type DateRange } from 'react-day-picker';
import { id as localeId } from 'react-day-picker/locale';

export type { DateRange };

type DateRangePickerProps = {
    value: DateRange | undefined;
    onChange: (range: DateRange | undefined) => void;
    placeholder?: string;
    numberOfMonths?: number;
    clearable?: boolean;
    className?: string;
};

// Contoh: 04/10/2026
const DATE_FORMAT = 'dd/MM/yyyy';

// Rentang default: tanggal 1 sampai tanggal terakhir bulan berjalan
export const getCurrentMonthRange = (date = new Date()): DateRange => ({
    from: startOfMonth(date),
    to: endOfMonth(date),
});

// "04/10/2026" untuk satu tanggal, "04/10/2026 – 10/10/2026" untuk rentang
export const formatDateRange = (range: DateRange): string => {
    if (!range.from) return '';
    if (!range.to || isSameDay(range.from, range.to)) return format(range.from, DATE_FORMAT);

    return `${format(range.from, DATE_FORMAT)} – ${format(range.to, DATE_FORMAT)}`;
};

/**
 * Klik pertama memilih satu tanggal; klik kedua menjadikannya rentang (urutan otomatis).
 * Klik setelah rentang lengkap memulai pilihan baru.
 */
const nextDraft = (draft: DateRange | undefined, day: Date): DateRange => {
    if (!draft?.from || draft.to) return { from: day, to: undefined };
    if (isSameDay(day, draft.from)) return { from: day, to: undefined };

    return isBefore(day, draft.from) ? { from: day, to: draft.from } : { from: draft.from, to: day };
};

// Satu tanggal dikirim sebagai { from, to: undefined }
const normalize = (range: DateRange): DateRange =>
    range.from && range.to && !isAfter(range.to, range.from) ? { from: range.from, to: undefined } : range;

// Hari ini disorot (latar & teks warna utama); tanggal terpilih tetap memakai gaya pilihan
const todayClassName = cn(
    'bg-primary/10 text-primary rounded-(--cell-radius) font-semibold data-[selected=true]:rounded-none',
    getDefaultClassNames().today,
);

/**
 * Pilih satu tanggal atau rentang tanggal. Pilihan baru berlaku setelah tombol "Terapkan" ditekan;
 * menutup popover atau "Batal" membuang pilihan yang belum diterapkan.
 */
export function DateRangePicker({
    value,
    onChange,
    placeholder = 'Pilih tanggal',
    numberOfMonths = 2,
    clearable = true,
    className,
}: DateRangePickerProps) {
    const [open, setOpen] = useState(false);
    const [draft, setDraft] = useState<DateRange | undefined>(value);
    const showClear = clearable && value?.from;

    const handleOpenChange = (next: boolean) => {
        // Mulai dari nilai yang sedang diterapkan setiap kali dibuka
        if (next) setDraft(value);
        setOpen(next);
    };

    const apply = () => {
        if (!draft?.from) return;
        onChange(normalize(draft));
        setOpen(false);
    };

    return (
        <div className={cn('relative w-72', className)}>
            <Popover open={open} onOpenChange={handleOpenChange}>
                <PopoverTrigger asChild>
                    <Button variant="outline" className={cn('w-full justify-start px-2.5 font-normal', showClear && 'pr-9')}>
                        <CalendarIcon data-icon="inline-start" />
                        {value?.from ? (
                            <span className="truncate">{formatDateRange(value)}</span>
                        ) : (
                            <span className="text-muted-foreground">{placeholder}</span>
                        )}
                    </Button>
                </PopoverTrigger>
                <PopoverContent className="w-auto p-0" align="end">
                    <Calendar
                        mode="range"
                        locale={localeId}
                        defaultMonth={value?.from}
                        selected={draft}
                        onSelect={(_, day) => setDraft((current) => nextDraft(current, day))}
                        numberOfMonths={numberOfMonths}
                        showOutsideDays={false}
                        classNames={{ today: todayClassName }}
                    />
                    <div className="flex items-center justify-between gap-3 border-t px-3 py-2.5">
                        <p className="text-muted-foreground text-sm">
                            {draft?.from ? (
                                <span className="text-foreground font-medium">{formatDateRange(draft)}</span>
                            ) : (
                                'Pilih satu tanggal atau rentang'
                            )}
                        </p>
                        <div className="flex gap-2">
                            <Button variant="outline" size="sm" onClick={() => setOpen(false)}>
                                Batal
                            </Button>
                            <Button size="sm" onClick={apply} disabled={!draft?.from}>
                                Terapkan
                            </Button>
                        </div>
                    </div>
                </PopoverContent>
            </Popover>
            {showClear && (
                <button
                    type="button"
                    onClick={() => onChange(undefined)}
                    className="text-muted-foreground hover:text-foreground focus-visible:text-foreground focus-visible:ring-ring/50 absolute inset-y-0 right-0 flex w-9 items-center justify-center rounded-r-md outline-none focus-visible:ring-3"
                >
                    <X className="size-4" />
                    <span className="sr-only">Hapus tanggal</span>
                </button>
            )}
        </div>
    );
}
