import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';

export type FilterTabItem<T extends string> = {
    value: T;
    label: string;
};

type FilterTabsProps<T extends string> = {
    value: T;
    items: FilterTabItem<T>[];
    // Jumlah data per tab, ditampilkan sebagai badge di samping label
    counts: Record<T, number>;
    onChange: (value: T) => void;
    // Label aksesibilitas daftar tab, contoh "Filter status user"
    label: string;
};

/**
 * Tab filter bergaris bawah dengan badge jumlah, dipakai di toolbar tabel.
 *
 * @example <FilterTabs value={tab} items={STATUS_TABS} counts={counts} onChange={setTab} label="Filter status user" />
 */
export function FilterTabs<T extends string>({ value, items, counts, onChange, label }: FilterTabsProps<T>) {
    return (
        <Tabs value={value} onValueChange={(next) => onChange(next as T)}>
            <TabsList aria-label={label} className="h-auto gap-6 rounded-none bg-transparent p-0">
                {items.map((item) => (
                    <TabsTrigger
                        key={item.value}
                        value={item.value}
                        className="group text-muted-foreground hover:text-foreground data-[state=active]:border-primary data-[state=active]:text-foreground h-auto flex-none rounded-none border-0 border-b-2 border-transparent px-0.5 pt-1 pb-3 font-normal data-[state=active]:bg-transparent data-[state=active]:shadow-none"
                    >
                        {item.label}
                        <span className="bg-muted text-muted-foreground group-data-[state=active]:bg-foreground group-data-[state=active]:text-background rounded-full px-1.5 py-px text-xs">
                            {counts[item.value]}
                        </span>
                    </TabsTrigger>
                ))}
            </TabsList>
        </Tabs>
    );
}
