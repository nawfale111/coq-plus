import { usePage } from '@inertiajs/react';
import { Bell, Search } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { UserInfo } from '@/components/user-info';
import { UserMenuContent } from '@/components/user-menu-content';
import type { Auth, BreadcrumbItem as BreadcrumbItemType } from '@/types';

type PageProps = {
    auth: Auth;
};

function roleLabel(role: Auth['user']['role']): string {
    if (role === 'ADMIN') {
        return 'Admin';
    }

    if (role === 'COMMERCIAL') {
        return 'Commercial';
    }

    return 'Sans rôle';
}

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { auth } = usePage<PageProps>().props;
    const currentTitle = breadcrumbs.at(-1)?.title ?? 'Tableau de bord';

    return (
        <header className="flex min-h-16 shrink-0 items-center gap-3 border-b border-sidebar-border/50 bg-background/95 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:min-h-12 md:px-5">
            <div className="flex min-w-0 flex-1 items-center gap-3">
                <SidebarTrigger className="-ml-1" aria-label="Navigation" />
                <div className="min-w-0">
                    <h1 className="truncate text-sm font-semibold text-foreground md:hidden">
                        {currentTitle}
                    </h1>
                    <div className="hidden md:block">
                        <Breadcrumbs breadcrumbs={breadcrumbs} />
                    </div>
                </div>
            </div>

            <div className="flex min-w-0 items-center gap-2">
                <Button
                    variant="outline"
                    className="hidden h-9 w-40 min-w-0 justify-start gap-2 text-muted-foreground shadow-none md:inline-flex lg:w-52 xl:w-72"
                    type="button"
                >
                    <Search className="size-4" />
                    <span className="min-w-0 flex-1 truncate text-left">
                        Rechercher...
                    </span>
                    <kbd className="hidden rounded border bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground lg:inline">
                        ⌘K
                    </kbd>
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    className="md:hidden"
                    type="button"
                    aria-label="Rechercher"
                >
                    <Search className="size-4" />
                </Button>

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon"
                            type="button"
                            aria-label="Notifications"
                        >
                            <Bell className="size-4" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-64">
                        <DropdownMenuLabel>Notifications</DropdownMenuLabel>
                        <div className="px-2 py-6 text-center text-sm text-muted-foreground">
                            Aucune notification
                        </div>
                    </DropdownMenuContent>
                </DropdownMenu>

                <Badge
                    variant="outline"
                    className="hidden border-red-200 bg-red-50 text-red-700 sm:inline-flex dark:border-red-950 dark:bg-red-950/40 dark:text-red-300"
                >
                    {roleLabel(auth.user.role)}
                </Badge>

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            variant="ghost"
                            className="h-10 max-w-40 min-w-0 gap-2 px-2"
                            type="button"
                            aria-label="Menu utilisateur"
                        >
                            <UserInfo user={auth.user} />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent className="w-64" align="end">
                        <UserMenuContent user={auth.user} />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>
    );
}
