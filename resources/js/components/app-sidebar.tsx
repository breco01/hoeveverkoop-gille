import { Link, usePage } from "@inertiajs/react";
import {
    Boxes,
    CalendarClock,
    LayoutDashboard,
    MapPin,
    Package,
    PackageOpen,
    Settings,
    ShoppingBasket,
    Truck,
    Users,
} from "lucide-react";

import AppLogo from "@/components/app-logo";
import { NavMain } from "@/components/nav-main";
import { NavUser } from "@/components/nav-user";

import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from "@/components/ui/sidebar";

import { dashboard } from "@/routes";
import type { NavItem } from "@/types";

type SidebarPageProps = {
    auth: {
        role: "customer" | "admin" | "driver" | "system_admin" | null;
    };
};

export function AppSidebar() {
    const { auth } = usePage<SidebarPageProps>().props;

    const role = auth.role;

    const mainNavItems: NavItem[] = [];

    // Klantenportaal
    if (role === "customer") {
        mainNavItems.push(
            {
                title: "Mijn overzicht",
                href: "/customer",
                icon: LayoutDashboard,
            },
            {
                title: "Productcatalogus",
                href: "/customer/products",
                icon: ShoppingBasket,
            },
            {
                title: "Openingsuren & leveringen",
                href: "/customer/weekly-schedule",
                icon: CalendarClock,
            },
        );
    }

    // Beheerdersportaal
    if (role === "admin" || role === "system_admin") {
        mainNavItems.push(
            {
                title: "Beheerdersdashboard",
                href: "/admin",
                icon: LayoutDashboard,
            },
            {
                title: "Productbeheer",
                href: "/admin/products",
                icon: Package,
            },
            {
                title: "Baktypesbeheer",
                href: "/admin/crate-types",
                icon: PackageOpen,
            },
            {
                title: "Voorraadbeheer",
                href: "/admin/stock",
                icon: Boxes,
            },
            {
                title: "Leverzones",
                href: "/admin/delivery-zones",
                icon: MapPin,
            },
            {
                title: "Klantenbeheer",
                href: "/admin/customers",
                icon: Users,
            },
        );
    }

    // Chauffeursportaal
    if (role === "driver") {
        mainNavItems.push({
            title: "Mijn leveringen",
            href: "/driver",
            icon: Truck,
        });
    }

    // Systeembeheer
    if (role === "system_admin") {
        mainNavItems.push({
            title: "Systeembeheer",
            href: "/system",
            icon: Settings,
        });
    }

    return (
        <Sidebar collapsible="icon" variant="sidebar">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
