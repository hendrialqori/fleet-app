import { Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuBadge, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';

export type NavItem = {
    title: string;
    url: string;
    icon: LucideIcon;
    // Label kecil di kanan menu, contoh "Baru"
    badge?: string;
};

export type NavSection = {
    // null = tanpa judul seksi (menu paling atas, mis. Beranda)
    title: string | null;
    items: NavItem[];
};

/**
 * Satu seksi menu sidebar: judul kecil lalu daftar menu satu tingkat (tanpa dropdown).
 * Menu aktif diberi latar dan ikon berwarna utama.
 */
export function NavMain({ section }: { section: NavSection }) {
    const path = usePage().url.split('?')[0];

    return (
        <SidebarGroup className="py-1">
            {section.title && <SidebarGroupLabel>{section.title}</SidebarGroupLabel>}
            <SidebarMenu>
                {section.items.map((item) => (
                    <SidebarMenuItem key={item.url}>
                        <SidebarMenuButton
                            asChild
                            tooltip={item.title}
                            isActive={path === item.url}
                            className="[&>svg]:text-sidebar-foreground/60 data-[active=true]:[&>svg]:text-primary"
                        >
                            <Link href={item.url} prefetch>
                                <item.icon strokeWidth={1.5} />
                                <span>{item.title}</span>
                            </Link>
                        </SidebarMenuButton>
                        {item.badge && (
                            <SidebarMenuBadge className="text-sidebar-foreground/70 rounded-full border border-dashed px-1.5 text-[10px] font-medium">
                                {item.badge}
                            </SidebarMenuBadge>
                        )}
                    </SidebarMenuItem>
                ))}
            </SidebarMenu>
        </SidebarGroup>
    );
}
