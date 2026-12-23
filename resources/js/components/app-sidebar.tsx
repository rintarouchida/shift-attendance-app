import { Link, usePage } from '@inertiajs/react';
import { CalendarClock, CalendarCheck, LayoutGrid, Users } from 'lucide-react';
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
import { index as availabilitiesIndex } from '@/routes/availabilities';
import { index as shiftWeeksIndex } from '@/routes/shift-weeks';
import { index as staffIndex } from '@/routes/staff';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'ダッシュボード',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const availabilityNavItem: NavItem = {
    title: 'シフト希望',
    href: availabilitiesIndex(),
    icon: CalendarCheck,
};

const deadlineNavItem: NavItem = {
    title: '希望の締め切り',
    href: shiftWeeksIndex(),
    icon: CalendarClock,
};

const staffNavItem: NavItem = {
    title: 'スタッフ',
    href: staffIndex(),
    icon: Users,
};

export function AppSidebar() {
    const { auth } = usePage().props;
    const items = [
        ...mainNavItems,
        ...(auth.can.submitAvailability ? [availabilityNavItem] : []),
        ...(auth.can.manageDeadlines ? [deadlineNavItem] : []),
        ...(auth.can.viewStaff ? [staffNavItem] : []),
    ];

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
                <NavMain items={items} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
