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
          url: "/activity-logs",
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
          title: "User",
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

export function AppSidebar({ ...props }: React.ComponentProps<typeof Sidebar>) {
  return (
    <Sidebar collapsible="icon" {...props}>
      <SidebarHeader>
        <TeamSwitcher teams={data.teams} />
      </SidebarHeader>
      <SidebarContent>
        <NavMain items={data.navMain} />
      </SidebarContent>
      <SidebarFooter>
        <NavUser />
      </SidebarFooter>
      <SidebarRail />
    </Sidebar>
  )
}
