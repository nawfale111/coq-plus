import { Link, usePage } from '@inertiajs/react';
import {
    ArchiveRestore,
    BarChart3,
    Boxes,
    ClipboardList,
    CreditCard,
    FileText,
    LayoutDashboard,
    PackageCheck,
    ReceiptText,
    Scale,
    Settings,
    ShieldCheck,
    Target,
    Truck,
    UserRoundPlus,
    UsersRound,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import type { SidebarNavGroup } from '@/components/nav-main';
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
import { index as externalClientsIndex } from '@/routes/external-clients';
import { index as productsIndex } from '@/routes/products';
import { index as standardClientsIndex } from '@/routes/standard-clients';
import type { Auth } from '@/types';

type PageProps = {
    auth: Auth;
};

function navigationGroups(canAccessAdmin: boolean): SidebarNavGroup[] {
    return [
        {
            title: 'Principal',
            items: [
                {
                    title: 'Tableau de bord',
                    href: dashboard(),
                    icon: LayoutDashboard,
                },
            ],
        },
        {
            title: 'Ventes',
            items: [
                {
                    title: 'Commandes',
                    icon: ClipboardList,
                    disabled: true,
                    badge: 'Bientôt',
                },
                {
                    title: 'Clients',
                    href: standardClientsIndex(),
                    icon: UsersRound,
                },
                {
                    title: 'Clients externes',
                    href: externalClientsIndex(),
                    icon: UserRoundPlus,
                },
                {
                    title: 'Produits',
                    href: productsIndex(),
                    icon: Boxes,
                },
                {
                    title: 'Paiements',
                    icon: CreditCard,
                    disabled: true,
                    badge: 'Bientôt',
                },
            ],
        },
        {
            title: 'Documents',
            items: [
                { title: 'BL', icon: Truck, disabled: true, badge: 'Bientôt' },
                {
                    title: 'Bons de Charge',
                    icon: PackageCheck,
                    disabled: true,
                    badge: 'Bientôt',
                },
                {
                    title: 'Factures',
                    icon: ReceiptText,
                    disabled: true,
                    badge: 'Bientôt',
                },
            ],
        },
        {
            title: 'Suivi',
            items: [
                {
                    title: 'Retours',
                    icon: ArchiveRestore,
                    disabled: true,
                    badge: 'Bientôt',
                },
                {
                    title: 'Réconciliation',
                    icon: Scale,
                    disabled: true,
                    badge: 'Bientôt',
                },
                {
                    title: 'Objectifs',
                    icon: Target,
                    disabled: true,
                    badge: 'Bientôt',
                },
                {
                    title: 'Rapports',
                    icon: BarChart3,
                    disabled: true,
                    badge: 'Bientôt',
                },
            ],
        },
        ...(canAccessAdmin
            ? [
                  {
                      title: 'Administration',
                      items: [
                          {
                              title: 'Utilisateurs',
                              href: '/admin/users',
                              icon: ShieldCheck,
                          },
                          {
                              title: 'Audit',
                              icon: FileText,
                              disabled: true,
                              badge: 'Bientôt',
                          },
                          {
                              title: 'Paramètres',
                              icon: Settings,
                              disabled: true,
                              badge: 'Bientôt',
                          },
                      ],
                  },
              ]
            : []),
    ];
}

export function AppSidebar() {
    const { auth } = usePage<PageProps>().props;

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
                <NavMain groups={navigationGroups(auth.can.accessAdmin)} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
