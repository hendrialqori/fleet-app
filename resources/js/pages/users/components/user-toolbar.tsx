import { Search } from 'lucide-react';

import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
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
            <Tabs value={tab} onValueChange={(value) => onTabChange(value as StatusTab)}>
                <TabsList aria-label="Filter status user" className="h-auto gap-6 rounded-none bg-transparent p-0">
                    {STATUS_TABS.map((item) => (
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

            <div className="flex flex-wrap items-center gap-2 pb-3">
                <div className="relative w-full sm:w-60">
                    <Label htmlFor="user-search" className="sr-only">
                        Cari user
                    </Label>
                    <Search aria-hidden className="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2" />
                    <Input
                        id="user-search"
                        type="search"
                        placeholder="Cari nama atau email…"
                        autoComplete="off"
                        className="bg-white pl-9"
                        value={query}
                        onChange={(event) => onQueryChange(event.target.value)}
                    />
                </div>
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
