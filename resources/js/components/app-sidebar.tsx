"use client"

import * as React from "react"

import { NavMain } from "@/components/nav-main"
import { NavUser } from "@/components/nav-user"
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarHeader,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarRail,
} from "@/components/ui/sidebar"
import { usePermission } from "@/hooks/use-permission"
import type { PermissionKey } from "@/lib/permissions"
import { Link } from "@inertiajs/react"
import { ChartSpline, Database, ShieldCheck, ClipboardListIcon, Settings } from "lucide-react"

const data = {
  navMain: [
    {
      // Tanpa submenu: klik langsung membuka /dashboard
      title: "Dashboard",
      url: "/dashboard",
      icon: (
        <ChartSpline />
      ),
    },
    // {
    //   title: "Monitoring",
    //   url: "#",
    //   icon: (
    //     <Truck />
    //   ),
    //   items: [
    //     {
    //       title: "Cartrack Monitoring",
    //       url: "/cartrack-monitoring",
    //     },
    //   ],
    // },
    {
      title: "Laporan",
      url: "#",
      icon: (
        <ClipboardListIcon />
      ),
      items: [
         {
          title: "Log Aktivitas Pengemudi",
          url: "/driver-logs",
        },
        {
          title: "Temuan Admin Fleet",
          url: "/finding-reports",
        },
        // {
        //   title: "Temuan Admin IT",
        //   url: "/finding-reports-fleet",
        // }
      ],
    },
    {
      title: "Master Data",
      url: "#",
      icon: (
        <Database />
      ),
      items: [
        {
          title: "Kendaraan",
          url: "/vehicles",
        },
        {
          title: "Pengemudi",
          url: "/drivers",
        },
        {
          title: "Lokasi",
          url: "/locations",
        },
      ],
    },
    {
      title: "Hak Akses",
      url: "#",
      icon: (
        <ShieldCheck />
      ),
      items: [
        {
          title: "Users",
          url: "/users",
        },
        {
          title: "Permission",
          url: "/permissions",
        },
      ],
    },
    {
      // Pengaturan milik user sendiri; tampil untuk semua user
      title: "Pengaturan",
      url: "#",
      icon: (
        <Settings />
      ),
      items: [
        {
          title: "Notifikasi",
          url: "/settings/notifications",
        },
      ],
    },
  ],
}

// Permission "read" yang dibutuhkan setiap halaman (sama dengan middleware route di routes/web.php).
// Halaman yang tidak terdaftar di sini (mis. Dashboard) selalu tampil.
const READ_PERMISSION_BY_URL: Record<string, PermissionKey> = {
  "/driver-logs": "driver-logs:read",
  "/finding-reports": "finding-reports:read",
  "/vehicles": "vehicles:read",
  "/drivers": "drivers:read",
  "/locations": "locations:read",
  "/users": "users:read",
  "/permissions": "permissions:read",
}

export function AppSidebar({ ...props }: React.ComponentProps<typeof Sidebar>) {
  const { can } = usePermission()

  // Sembunyikan menu tanpa permission read, lalu grup yang submenunya habis tersaring
  const canOpen = (url: string) => !READ_PERMISSION_BY_URL[url] || can(READ_PERMISSION_BY_URL[url])
  const navMain = data.navMain
    .map((item) => (item.items ? { ...item, items: item.items.filter((subItem) => canOpen(subItem.url)) } : item))
    .filter((item) => (item.items ? item.items.length > 0 : canOpen(item.url)))

  return (
    <Sidebar collapsible="icon" {...props}>
      <SidebarHeader className="border-b border-sidebar-border">
        {/* Logo & nama aplikasi; klik membuka dashboard */}
        <SidebarMenu>
          <SidebarMenuItem>
            <SidebarMenuButton size="lg" asChild tooltip="Fleet App">
              <Link href="/dashboard">
                <div className="flex aspect-square size-8 shrink-0 items-center justify-center rounded-full bg-white p-0.5 shadow-sm ring-1 ring-black/5">
                  <img src="/pb1.png" alt="Logo CV. Putra Borneo Satu" className="size-full object-contain" />
                </div>
                <div className="grid flex-1 text-left leading-tight">
                  <span className="truncate font-heading text-sm font-semibold">CV. Putra Borneo Satu</span>
                  <span className="truncate text-xs font-medium text-muted-foreground">Fleet App</span>
                </div>
              </Link>
            </SidebarMenuButton>
          </SidebarMenuItem>
        </SidebarMenu>
      </SidebarHeader>
      <SidebarContent>
        <NavMain items={navMain} />
      </SidebarContent>
      <SidebarFooter className="border-t border-sidebar-border">
        <NavUser />
      </SidebarFooter>
      <SidebarRail />
    </Sidebar>
  )
}
