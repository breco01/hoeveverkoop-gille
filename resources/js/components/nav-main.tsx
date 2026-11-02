import { Link } from "@inertiajs/react";
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from "@/components/ui/sidebar";
import { useCurrentUrl } from "@/hooks/use-current-url";
import type { NavItem } from "@/types";

export function NavMain({ items }: { items: NavItem[] }) {
    const { currentUrl, isCurrentUrl } = useCurrentUrl();

    const isActive = (href: NavItem["href"]): boolean => {
        const url = typeof href === "string" ? href : href.url;

        const path = new URL(
            url,
            typeof window !== "undefined"
                ? window.location.origin
                : "http://localhost",
        ).pathname;

        if (path === "/") {
            return isCurrentUrl(href);
        }

        return currentUrl === path || currentUrl.startsWith(`${path}/`);
    };

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel>Platform</SidebarGroupLabel>

            <SidebarMenu>
                {items.map((item) => (
                    <SidebarMenuItem key={item.title}>
                        <SidebarMenuButton
                            asChild
                            isActive={isActive(item.href)}
                            tooltip={{ children: item.title }}
                        >
                            <Link href={item.href} prefetch>
                                {item.icon && <item.icon />}
                                <span>{item.title}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                ))}
            </SidebarMenu>
        </SidebarGroup>
    );
}
