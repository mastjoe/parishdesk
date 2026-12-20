import {
    BookHeart,
    BookMarked,
    CalendarDays,
    Cake,
    Church,
    Cross,
    HeartHandshake,
    HandHeart,
    FileClock,
    History,
    House,
    UsersRound,
    LayoutGrid,
    Megaphone,
    Palette,
    ScrollText,
    Landmark,
    ShieldCheck,
    Users,
    Wallet,
} from '@lucide/vue';
import { dashboard } from '@/routes/admin';
import { index as activityIndex } from '@/routes/admin/activity';
import { index as announcementsIndex } from '@/routes/admin/announcements';
import { index as eventsIndex } from '@/routes/admin/events';
import { index as intentionsIndex } from '@/routes/admin/intentions';
import { index as massesIndex } from '@/routes/admin/masses';
import { index as certificateRequestsIndex } from '@/routes/admin/certificate-requests';
import { index as changeRequestsIndex } from '@/routes/admin/change-requests';
import { index as clergyIndex } from '@/routes/admin/clergy';
import { index as communitiesIndex } from '@/routes/admin/communities';
import { index as familiesIndex } from '@/routes/admin/families';
import { index as marriagesIndex } from '@/routes/admin/marriages';
import { celebrations, index as membersIndex } from '@/routes/admin/members';
import { index as rolesIndex } from '@/routes/admin/roles';
import { index as sacramentsIndex } from '@/routes/admin/sacraments';
import { index as societiesIndex } from '@/routes/admin/societies';
import { edit as appearanceEdit } from '@/routes/admin/settings/appearance';
import { edit as financeEdit } from '@/routes/admin/settings/finance';
import { edit as parishEdit } from '@/routes/admin/settings/parish';
import { index as usersIndex } from '@/routes/admin/users';
import type { NavGroup } from '@/types';

/**
 * The admin sidebar. Each item lists the permissions that reveal it; the
 * server enforces the same permissions on the routes themselves.
 */
export const adminNavigation: NavGroup[] = [
    {
        title: 'Overview',
        items: [{ title: 'Dashboard', href: dashboard(), icon: LayoutGrid }],
    },
    {
        title: 'People',
        items: [
            {
                title: 'Members',
                href: membersIndex(),
                icon: UsersRound,
                permissions: ['members.view'],
            },
            {
                title: 'Families',
                href: familiesIndex(),
                icon: House,
                permissions: ['families.view'],
            },
            {
                title: 'Communities',
                href: communitiesIndex(),
                icon: Church,
                permissions: ['communities.view', 'communities.manage'],
            },
            {
                title: 'Clergy',
                href: clergyIndex(),
                icon: Cross,
                permissions: ['clergy.view', 'clergy.manage'],
            },
            {
                title: 'Celebrations',
                href: celebrations(),
                icon: Cake,
                permissions: ['members.view'],
            },
            {
                title: 'Change requests',
                href: changeRequestsIndex(),
                icon: FileClock,
                permissions: ['members.change-requests.approve'],
            },
        ],
    },
    {
        title: 'Registers',
        items: [
            {
                title: 'Sacraments',
                href: sacramentsIndex(),
                icon: BookMarked,
                permissions: ['sacraments.view'],
            },
            {
                title: 'Marriages & banns',
                href: marriagesIndex(),
                icon: HeartHandshake,
                permissions: ['marriages.view'],
            },
            {
                title: 'Certificate requests',
                href: certificateRequestsIndex(),
                icon: ScrollText,
                permissions: ['sacraments.certificate-requests.manage'],
            },
        ],
    },
    {
        title: 'Parish life',
        items: [
            {
                title: 'Societies',
                href: societiesIndex(),
                icon: HandHeart,
                permissions: [
                    'societies.view',
                    'societies.create',
                    'societies.update',
                    'societies.delete',
                ],
            },
            {
                title: 'Announcements',
                href: announcementsIndex(),
                icon: Megaphone,
                permissions: ['announcements.view', 'announcements.manage'],
            },
            {
                title: 'Events',
                href: eventsIndex(),
                icon: CalendarDays,
                permissions: ['events.view', 'events.manage'],
            },
            {
                title: 'Mass times',
                href: massesIndex(),
                icon: Church,
                permissions: ['masses.schedule.manage'],
            },
            {
                title: 'Mass intentions',
                href: intentionsIndex(),
                icon: BookHeart,
                permissions: [
                    'masses.intentions.view',
                    'masses.intentions.manage',
                ],
            },
        ],
    },
    {
        title: 'Access control',
        items: [
            {
                title: 'Users',
                href: usersIndex(),
                icon: Users,
                permissions: ['users.view'],
            },
            {
                title: 'Roles',
                href: rolesIndex(),
                icon: ShieldCheck,
                permissions: ['roles.view'],
            },
            {
                title: 'Audit log',
                href: activityIndex(),
                icon: History,
                permissions: ['activity.view'],
            },
        ],
    },
    {
        title: 'Settings',
        items: [
            {
                title: 'Parish profile',
                href: parishEdit(),
                icon: Landmark,
                permissions: ['settings.parish.update'],
            },
            {
                title: 'Appearance',
                href: appearanceEdit(),
                icon: Palette,
                permissions: ['settings.appearance.update'],
            },
            {
                title: 'Finance',
                href: financeEdit(),
                icon: Wallet,
                permissions: ['settings.finance.update'],
            },
        ],
    },
];
