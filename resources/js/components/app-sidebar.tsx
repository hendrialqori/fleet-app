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
import { GalleryVerticalEndIcon, ChartSpline, Database, ShieldCheck, ClipboardListIcon, Truck  } from "lucide-react"

// This is sample data.
const data = {
  user: {
    name: "Hendri Alqori",
    email: "hendrialqori@pb1.co.id",
    avatar: "/avatars/shadcn.jpg",
  },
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
      title: "Dashboard",
      url: "#",
      icon: (
        <ChartSpline />
      ),
      isActive: true,
      items: [
        {
          title: "Rekap",
          url: "#",
        },
      ],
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
          title: "Log Aktivitas Driver",
          url: "/log-activity-driver",
        },
        {
          title: "Temuan Admin Fleet",
          url: "/finding-reports-fleet",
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
          title: "Fleet",
          url: "/fleet",
        },
        {
          title: "Driver",
          url: "/driver",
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
        <NavUser user={data.user} />
      </SidebarFooter>
      <SidebarRail />
    </Sidebar>
  )
}
