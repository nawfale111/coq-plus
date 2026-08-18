import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';

type SidebarNavItem = {
    title: string;
    href?: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    disabled?: boolean;
    badge?: string;
};

export type SidebarNavGroup = {
    title: string;
    items: SidebarNavItem[];
};

export function NavMain({ groups = [] }: { groups: SidebarNavGroup[] }) {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <>
            {groups.map((group) => (
                <SidebarGroup key={group.title} className="px-2 py-1">
                    <SidebarGroupLabel>{group.title}</SidebarGroupLabel>
                    <SidebarGroupContent>
                        <SidebarMenu>
                            {group.items.map((item) => {
                                const Icon = item.icon;
                                const isDisabled = item.disabled || !item.href;

                                return (
                                    <SidebarMenuItem key={item.title}>
                                        <SidebarMenuButton
                                            asChild={!isDisabled}
                                            disabled={isDisabled}
                                            isActive={
                                                item.href
                                                    ? isCurrentUrl(item.href)
                                                    : false
                                            }
                                            tooltip={{ children: item.title }}
                                            aria-label={item.title}
                                            className={
                                                item.badge ? 'pr-16' : undefined
                                            }
                                        >
                                            {isDisabled ? (
                                                <>
                                                    {Icon && <Icon />}
                                                    <span>{item.title}</span>
                                                </>
                                            ) : (
                                                <Link href={item.href} prefetch>
                                                    {Icon && <Icon />}
                                                    <span>{item.title}</span>
                                                </Link>
                                            )}
                                        </SidebarMenuButton>
                                        {item.badge && (
                                            <SidebarMenuBadge>
                                                {item.badge}
                                            </SidebarMenuBadge>
                                        )}
                                    </SidebarMenuItem>
                                );
                            })}
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
            ))}
        </>
    );
}
