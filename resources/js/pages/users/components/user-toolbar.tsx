import { FilterTabs } from '@/components/filter-tabs';
import { SearchInput } from '@/components/search-input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { Role } from '@/types/rbac';
import { ALL_ROLES, STATUS_TABS, type StatusTab } from '../lib/filters';

type UserToolbarProps = {
    tab: StatusTab;
    counts: Record<StatusTab, number>;
    query: string;
    role: string;
    roles: Role[];
    onTabChange: (tab: StatusTab) => void;
    onQueryChange: (query: string) => void;
    onRoleChange: (role: string) => void;
};

export function UserToolbar({ tab, counts, query, role, roles, onTabChange, onQueryChange, onRoleChange }: UserToolbarProps) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 border-b border-[#ECECEF] px-5 pt-3">
            <FilterTabs value={tab} items={STATUS_TABS} counts={counts} onChange={onTabChange} label="Filter status user" />

            <div className="flex flex-wrap items-center gap-2 pb-3">
                <SearchInput id="user-search" label="Cari user" placeholder="Cari nama atau email…" value={query} onChange={onQueryChange} />
                <Label htmlFor="user-role-filter" className="text-muted-foreground font-normal">
                    Role
                </Label>
                <Select value={role} onValueChange={onRoleChange}>
                    <SelectTrigger id="user-role-filter" className="min-w-36 bg-white">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL_ROLES}>Semua role</SelectItem>
                        {roles.map((item) => (
                            <SelectItem key={item.id} value={item.name}>
                                {item.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
        </div>
    );
}
