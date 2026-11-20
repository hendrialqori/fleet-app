import { DateRangePicker, type DateRange } from '@/components/date-range-picker';
import { FilterTabs } from '@/components/filter-tabs';
import { REFUEL_TABS, type RefuelTab } from '../lib/filters';
import { NoPolisiFilter, type NoPolisiSelection } from './no-polisi-filter';

type LogToolbarProps = {
    tab: RefuelTab;
    counts: Record<RefuelTab, number>;
    range: DateRange | undefined;
    plateSelection: NoPolisiSelection;
    // Daftar no polisi untuk pilihan filter
    plateOptions: string[];
    onTabChange: (tab: RefuelTab) => void;
    onRangeChange: (range: DateRange | undefined) => void;
    onPlatesChange: (selection: NoPolisiSelection) => void;
};

export function LogToolbar({ tab, counts, range, plateSelection, plateOptions, onTabChange, onRangeChange, onPlatesChange }: LogToolbarProps) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 border-b border-[#ECECEF] px-5 pt-3">
            <FilterTabs value={tab} items={REFUEL_TABS} counts={counts} onChange={onTabChange} label="Filter status pengisian BBM" />

            <div className="flex flex-wrap items-center gap-2 pb-3">
                <DateRangePicker value={range} onChange={onRangeChange} placeholder="Semua tanggal" className="w-full sm:w-72" />
                <NoPolisiFilter options={plateOptions} value={plateSelection} onChange={onPlatesChange} />
            </div>
        </div>
    );
}
