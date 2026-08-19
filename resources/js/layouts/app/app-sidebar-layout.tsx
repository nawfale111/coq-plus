import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            {/*
                `overflow-x-clip` (not `hidden`): per the CSS overflow spec a
                `hidden` axis forces the opposite axis from `visible` to `auto`,
                which turned this <main> into a second vertical scroll container
                nested inside the scrolling document. `clip` is exempt from that
                rule, so horizontal content stays clipped while the document
                remains the single vertical scroll owner.
            */}
            <AppContent variant="sidebar" className="overflow-x-clip">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {children}
            </AppContent>
        </AppShell>
    );
}
