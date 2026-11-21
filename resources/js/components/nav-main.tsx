import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from "@/components/ui/collapsible"
import {
  SidebarGroup,
  SidebarGroupLabel,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarMenuSub,
  SidebarMenuSubButton,
  SidebarMenuSubItem,
} from "@/components/ui/sidebar"
import { Link, usePage } from "@inertiajs/react"
import { ChevronRightIcon } from "lucide-react"

export function NavMain({
  items,
}: {
  items: {
    title: string
    url: string
    icon?: React.ReactNode
    isActive?: boolean
    items?: {
      title: string
      url: string
    }[]
  }[]
}) {
  const { url } = usePage()
  const isCurrent = (href: string) => href !== "#" && url.split("?")[0] === href
  // Menu aktif cukup ditandai ikonnya (warna utama); grup yang berisi halaman aktif ikut ditandai
  const activeClass = "data-[active=true]:[&>svg]:text-primary"

  return (
    <SidebarGroup>
      <SidebarGroupLabel>Menu</SidebarGroupLabel>
      <SidebarMenu>
        {items.map((item) =>
          // Menu tanpa submenu langsung menjadi link ke halamannya (tanpa dropdown)
          !item.items?.length ? (
            <SidebarMenuItem key={item.title}>
              <SidebarMenuButton asChild tooltip={item.title} isActive={isCurrent(item.url)} className={activeClass}>
                <Link href={item.url} prefetch>
                  {item.icon}
                  <span>{item.title}</span>
                </Link>
              </SidebarMenuButton>
            </SidebarMenuItem>
          ) : (
          <Collapsible
            key={item.title}
            asChild
            defaultOpen={item.isActive || item.items?.some((subItem) => isCurrent(subItem.url))}
            className="group/collapsible"
          >
            <SidebarMenuItem>
              <CollapsibleTrigger asChild>
                <SidebarMenuButton
                  tooltip={item.title}
                  // Ikon grup berwarna jika salah satu submenunya sedang dibuka
                  className={item.items?.some((subItem) => isCurrent(subItem.url)) ? "[&>svg:first-child]:text-primary" : undefined}
                >
                  {item.icon}
                  <span>{item.title}</span>
                  <ChevronRightIcon className="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                </SidebarMenuButton>
              </CollapsibleTrigger>
              <CollapsibleContent>
                <SidebarMenuSub>
                  {item.items?.map((subItem) => (
                    <SidebarMenuSubItem key={subItem.title}>
                      <SidebarMenuSubButton asChild isActive={isCurrent(subItem.url)} className={activeClass}>
                        {/* Url placeholder "#" tidak perlu request Inertia */}
                        {subItem.url === "#" ? (
                          <a href="#">
                            <span>{subItem.title}</span>
                          </a>
                        ) : (
                          <Link href={subItem.url} prefetch>
                            <span>{subItem.title}</span>
                          </Link>
                        )}
                      </SidebarMenuSubButton>
                    </SidebarMenuSubItem>
                  ))}
                </SidebarMenuSub>
              </CollapsibleContent>
            </SidebarMenuItem>
          </Collapsible>
          )
        )}
      </SidebarMenu>
    </SidebarGroup>
  )
}
