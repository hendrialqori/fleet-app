import { AppSidebar } from "@/components/app-sidebar"
import { NotificationBell } from "@/components/notifications/notification-bell"
import { PushSoundPlayer } from "@/components/notifications/push-sound-player"
import {
  SidebarInset,
  SidebarProvider,
  SidebarTrigger,
} from "@/components/ui/sidebar"

export default function AppMainLayout({ children }: { children: React.ReactNode }) {
  return (
    <SidebarProvider>
      {/* Memutar suara notifikasi browser saat ada push masuk dan tab ini terbuka */}
      <PushSoundPlayer />
      <AppSidebar />
      {/* min-w-0: konten lebar (tabel) digulir di dalam kartunya, tidak melebarkan seluruh halaman */}
      <SidebarInset className="min-w-0">
        {/* Sticky: header tetap terlihat saat halaman digulir; latar diisi agar konten tidak tembus di belakangnya */}
        <header className="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-2 border-b bg-background transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12">
          <div className="flex items-center justify-between gap-2 px-4 w-full">
            <SidebarTrigger className="-ml-1" />
            <NotificationBell />
          </div>
        </header>
        {/* flex-1 + flex-col agar konten halaman bisa mengisi sisa tinggi di bawah header */}
        <section className="mx-5 flex flex-1 flex-col">
            {children}
        </section>
      </SidebarInset>
    </SidebarProvider>
  )
}
