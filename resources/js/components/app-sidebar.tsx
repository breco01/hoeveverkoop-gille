import { Link, usePage } from '@inertiajs/react';
import { LayoutDashboard, Settings, Truck } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem, SharedData } from '@/types';

export function AppSidebar() {
    const { auth } = usePage<SharedData>().props;

    const role = auth.role;

    const mainNavItems: NavItem[] = [];

    if (role === 'customer') {
        mainNavItems.push({
            title: 'Mijn overzicht',
            href: '/customer',
            icon: LayoutDashboard,
        });
    }

    if (role === 'admin' || role === 'system_admin') {
        mainNavItems.push({
            title: 'Beheerdersdashboard',
            href: '/admin',
            icon: LayoutDashboard,
        });
    }

    if (role === 'driver') {
        mainNavItems.push({
            title: 'Mijn leveringen',
            href: '/driver',
            icon: Truck,
        });
    }

    if (role === 'system_admin') {
        mainNavItems.push({
            title: 'Systeembeheer',
            href: '/system',
            icon: Settings,
        });
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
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
