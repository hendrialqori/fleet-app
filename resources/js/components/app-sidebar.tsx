import { Link } from '@inertiajs/react';
import { Bell, ChartSpline, ClipboardList, FileSearch, KeyRound, MapPin, Truck, UserCog, UserRound, Users, Wrench } from 'lucide-react';
import * as React from 'react';

import { NavMain, type NavSection } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
} from '@/components/ui/sidebar';
import { usePermission } from '@/hooks/use-permission';
import type { PermissionKey } from '@/lib/permissions';

// Menu sidebar per seksi. Belum tampil: Cartrack Monitoring (/cartrack-monitoring, belum ada route)
// dan Temuan Admin IT (/finding-reports-fleet).
const SECTIONS: NavSection[] = [
    {
        title: null,
        items: [{ title: 'Beranda', url: '/dashboard', icon: ChartSpline }],
    },
    {
        title: 'Laporan',
        items: [
            { title: 'Log Aktivitas Pengemudi', url: '/driver-logs', icon: ClipboardList },
            { title: 'Pengajuan Service', url: '/service-requests', icon: Wrench },
            { title: 'Temuan Admin Fleet', url: '/finding-reports', icon: FileSearch },
        ],
    },
    {
        title: 'Master Data',
        items: [
            { title: 'Kendaraan', url: '/vehicles', icon: Truck },
            { title: 'Pengemudi', url: '/drivers', icon: UserRound },
            { title: 'Lokasi', url: '/locations', icon: MapPin },
        ],
    },
    {
        title: 'Hak Akses',
        items: [
            { title: 'Pengguna', url: '/users', icon: Users },
            { title: 'Peran & Izin', url: '/permissions', icon: KeyRound },
        ],
    },
    {
        // Pengaturan milik user sendiri; tampil untuk semua user
        title: 'Pengaturan',
        items: [
            { title: 'Profil', url: '/settings/profile', icon: UserCog },
            { title: 'Notifikasi', url: '/settings/notifications', icon: Bell },
        ],
    },
];

// Permission "read" yang dibutuhkan setiap halaman (sama dengan middleware route di routes/web.php).
// Halaman yang tidak terdaftar di sini (mis. Dashboard) selalu tampil.
const READ_PERMISSION_BY_URL: Record<string, PermissionKey> = {
    '/driver-logs': 'driver-logs:read',
    '/finding-reports': 'finding-reports:read',
    '/service-requests': 'service-requests:read',
    '/vehicles': 'vehicles:read',
    '/drivers': 'drivers:read',
    '/locations': 'locations:read',
    '/users': 'users:read',
    '/permissions': 'permissions:read',
};

// Di-memo: AppMainLayout dirender ulang bersama halamannya (mis. setiap ketikan di input pencarian),
// sedangkan sidebar hanya perlu berubah saat permission (props Inertia) berubah.
export const AppSidebar = React.memo(function AppSidebar({ ...props }: React.ComponentProps<typeof Sidebar>) {
    const { can } = usePermission();

    // Sembunyikan menu tanpa permission read, lalu seksi yang menunya habis tersaring
    const canOpen = (url: string) => !READ_PERMISSION_BY_URL[url] || can(READ_PERMISSION_BY_URL[url]);
    const sections = SECTIONS.map((section) => ({ ...section, items: section.items.filter((item) => canOpen(item.url)) })).filter(
        (section) => section.items.length > 0,
    );

    return (
        <Sidebar collapsible="icon" {...props}>
            <SidebarHeader className="border-sidebar-border border-b">
                {/* Logo & nama aplikasi; klik membuka dashboard */}
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild tooltip="Fleet App">
                            <Link href="/dashboard">
                                {/* Logo aplikasi sudah berbentuk ikon kotak membulat, jadi tidak perlu bingkai */}
                                <img src="/fleet.png" alt="Logo Fleet App" className="aspect-square size-8 shrink-0 rounded-lg object-contain" />
                                <div className="grid flex-1 text-left leading-tight">
                                    <span className="font-heading truncate text-sm font-semibold">Fleet App</span>
                                    <span className="text-muted-foreground truncate text-xs font-medium">Putra Borneo Satu</span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarContent className="gap-0 py-1">
                {sections.map((section) => (
                    <NavMain key={section.title ?? 'home'} section={section} />
                ))}
            </SidebarContent>
            <SidebarFooter className="border-sidebar-border border-t">
                <NavUser />
            </SidebarFooter>
            <SidebarRail />
        </Sidebar>
    );
});
