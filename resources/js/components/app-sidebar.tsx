"use client"

import * as React from "react"

import { NavMain } from "@/components/nav-main"
import { NavUser } from "@/components/nav-user"
import { TeamSwitcher } from "@/components/team-switcher"
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarHeader,
  SidebarRail,
} from "@/components/ui/sidebar"
import { usePermission } from "@/hooks/use-permission"
import type { PermissionKey } from "@/lib/permissions"
import { GalleryVerticalEndIcon, ChartSpline, Database, ShieldCheck, ClipboardListIcon } from "lucide-react"

// This is sample data.
const data = {
  teams: [
    {
      name: "Acme Inc",
      logo: (
        <GalleryVerticalEndIcon
        />
      ),
      plan: "Enterprise",
    }
  ],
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
      <SidebarHeader>
        <TeamSwitcher teams={data.teams} />
      </SidebarHeader>
      <SidebarContent>
        <NavMain items={navMain} />
      </SidebarContent>
      <SidebarFooter>
        <NavUser />
      </SidebarFooter>
      <SidebarRail />
    </Sidebar>
  )
}
