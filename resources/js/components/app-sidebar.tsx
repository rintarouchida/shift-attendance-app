import { Link, usePage } from '@inertiajs/react';
import {
    CalendarCheck,
    CalendarClock,
    CalendarDays,
    CalendarPlus,
    Clock,
    FilePenLine,
    ClipboardCheck,
    LayoutGrid,
    Mail,
    ScrollText,
    TabletSmartphone,
    UserCheck,
    Users,
} from 'lucide-react';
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
import { index as attendancesIndex } from '@/routes/attendances';
import { index as auditLogsIndex } from '@/routes/audit-logs';
import { index as availabilitiesIndex } from '@/routes/availabilities';
import { index as reviewsIndex } from '@/routes/correction-reviews';
import { index as correctionsIndex } from '@/routes/corrections';
import { index as demoMailsIndex } from '@/routes/demo-mails';
import { index as terminalsIndex } from '@/routes/punch-terminals';
import { show as shiftBoard } from '@/routes/shift-board';
import { index as shiftWeeksIndex } from '@/routes/shift-weeks';
import { index as shiftsIndex } from '@/routes/shifts';
import { index as staffIndex } from '@/routes/staff';
import { edit as requirementsEdit } from '@/routes/staffing-requirements';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'シフト',
        href: shiftsIndex(),
        icon: CalendarDays,
    },
    {
        title: '自分の出退勤',
        href: attendancesIndex(),
        icon: Clock,
    },
    {
        title: '出退勤の修正申請',
        href: correctionsIndex(),
        icon: FilePenLine,
    },
];

const availabilityNavItem: NavItem = {
    title: 'シフト希望',
    href: availabilitiesIndex(),
    icon: CalendarCheck,
};

const shiftBoardNavItem: NavItem = {
    title: 'シフト作成',
    href: shiftBoard(),
    icon: CalendarPlus,
};

const requirementNavItem: NavItem = {
    title: '必要な人数',
    href: requirementsEdit(),
    icon: UserCheck,
};

const deadlineNavItem: NavItem = {
    title: '希望の締め切り',
    href: shiftWeeksIndex(),
    icon: CalendarClock,
};

const reviewNavItem: NavItem = {
    title: '修正申請の確認',
    href: reviewsIndex(),
    icon: ClipboardCheck,
};

const terminalNavItem: NavItem = {
    title: '出退勤の端末',
    href: terminalsIndex(),
    icon: TabletSmartphone,
};

const auditLogNavItem: NavItem = {
    title: '操作の記録',
    href: auditLogsIndex(),
    icon: ScrollText,
};

const demoMailNavItem: NavItem = {
    title: '送信メール（お試し版）',
    href: demoMailsIndex(),
    icon: Mail,
};

const staffNavItem: NavItem = {
    title: 'スタッフ',
    href: staffIndex(),
    icon: Users,
};

export function AppSidebar() {
    const { auth, demo } = usePage().props;
    const items = [
        {
            title: auth.can.reviewCorrections ? 'ホーム' : 'マイページ',
            href: dashboard(),
            icon: LayoutGrid,
        },
        ...mainNavItems,
        ...(auth.can.submitAvailability ? [availabilityNavItem] : []),
        ...(auth.can.manageShifts ? [shiftBoardNavItem] : []),
        ...(auth.can.manageDeadlines ? [deadlineNavItem] : []),
        ...(auth.can.manageRequirements ? [requirementNavItem] : []),
        ...(auth.can.reviewCorrections ? [reviewNavItem] : []),
        ...(auth.can.viewStaff ? [staffNavItem] : []),
        ...(auth.can.manageTerminals ? [terminalNavItem] : []),
        ...(auth.can.viewAuditLogs ? [auditLogNavItem] : []),
        ...(demo ? [demoMailNavItem] : []),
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
