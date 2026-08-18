import { Head, usePage } from '@inertiajs/react';
import {
    BarChart3,
    CalendarDays,
    CircleDashed,
    ClipboardList,
    CreditCard,
    Gauge,
    LineChart,
    ReceiptText,
    Scale,
    Target,
    TrendingUp,
    WalletCards,
} from 'lucide-react';
import type { ComponentType, ReactNode, SVGProps } from 'react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';

type DashboardPageProps = {
    auth: Auth;
};

type KpiCardProps = {
    title: string;
    value: string;
    description: string;
    icon: ComponentType<SVGProps<SVGSVGElement>>;
    status?: 'neutral' | 'success' | 'warning' | 'critical';
};

type EmptySectionProps = {
    title: string;
    description: string;
    icon: ComponentType<SVGProps<SVGSVGElement>>;
    children?: ReactNode;
};

const statusStyles = {
    neutral:
        'border-neutral-200 bg-neutral-50 text-neutral-700 dark:border-neutral-800 dark:bg-neutral-900/50 dark:text-neutral-300',
    success:
        'border-green-200 bg-green-50 text-green-700 dark:border-green-950 dark:bg-green-950/40 dark:text-green-300',
    warning:
        'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-950 dark:bg-amber-950/40 dark:text-amber-300',
    critical:
        'border-red-200 bg-red-50 text-red-700 dark:border-red-950 dark:bg-red-950/40 dark:text-red-300',
};

function KpiCard({
    title,
    value,
    description,
    icon: Icon,
    status = 'neutral',
}: KpiCardProps) {
    return (
        <Card className="gap-4 rounded-lg border-border/80 bg-card py-5 shadow-xs">
            <CardHeader className="flex flex-row items-start justify-between gap-4 px-5">
                <div className="min-w-0 space-y-1">
                    <CardDescription className="truncate text-xs font-medium uppercase">
                        {title}
                    </CardDescription>
                    <CardTitle className="text-2xl font-semibold tracking-normal">
                        {value}
                    </CardTitle>
                </div>
                <span
                    className={`flex size-9 shrink-0 items-center justify-center rounded-md border ${statusStyles[status]}`}
                >
                    <Icon className="size-4" aria-hidden="true" />
                </span>
            </CardHeader>
            <CardContent className="px-5">
                <p className="text-sm text-muted-foreground">{description}</p>
            </CardContent>
        </Card>
    );
}

function EmptySection({
    title,
    description,
    icon: Icon,
    children,
}: EmptySectionProps) {
    return (
        <Card className="gap-5 rounded-lg border-border/80 bg-card py-5 shadow-xs">
            <CardHeader className="flex flex-row items-start justify-between gap-4 px-5">
                <div className="min-w-0 space-y-1">
                    <CardTitle className="text-base font-semibold">
                        {title}
                    </CardTitle>
                    <CardDescription>{description}</CardDescription>
                </div>
                <span className="flex size-9 shrink-0 items-center justify-center rounded-md border border-red-200 bg-red-50 text-red-700 dark:border-red-950 dark:bg-red-950/40 dark:text-red-300">
                    <Icon className="size-4" aria-hidden="true" />
                </span>
            </CardHeader>
            <CardContent className="px-5">{children}</CardContent>
        </Card>
    );
}

function EmptyState({ label }: { label: string }) {
    return (
        <div className="flex min-h-32 flex-col items-center justify-center rounded-md border border-dashed bg-muted/20 px-4 py-8 text-center">
            <CircleDashed
                className="mb-3 size-5 text-muted-foreground"
                aria-hidden="true"
            />
            <p className="text-sm font-medium text-foreground">{label}</p>
            <p className="mt-1 max-w-sm text-xs text-muted-foreground">
                Cette zone est prête pour les données réelles.
            </p>
        </div>
    );
}

function ChartPlaceholder() {
    return (
        <div
            className="relative min-h-72 overflow-hidden rounded-md border bg-muted/10"
            aria-label="Graphique vide en attente de données"
        >
            <div className="absolute inset-x-5 top-8 bottom-8 flex flex-col justify-between">
                {Array.from({ length: 5 }).map((_, index) => (
                    <div key={index} className="border-t border-dashed" />
                ))}
            </div>
            <div className="absolute inset-x-5 bottom-8 flex items-end gap-3">
                {Array.from({ length: 8 }).map((_, index) => (
                    <Skeleton
                        key={index}
                        className="h-2 flex-1 rounded-sm bg-muted"
                    />
                ))}
            </div>
            <div className="absolute inset-0 flex items-center justify-center px-4 text-center">
                <div>
                    <LineChart
                        className="mx-auto mb-3 size-6 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <p className="text-sm font-medium">
                        Aucune donnée disponible
                    </p>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Les valeurs seront affichées après connexion aux sources
                        métier.
                    </p>
                </div>
            </div>
        </div>
    );
}

function ObjectivePlaceholder({
    commercialScope,
}: {
    commercialScope: boolean;
}) {
    return (
        <div className="space-y-4">
            <div className="flex items-center justify-between gap-3 text-sm">
                <span className="font-medium">
                    {commercialScope ? 'Mon objectif' : 'Objectifs commerciaux'}
                </span>
                <Badge variant="outline">Aucune donnée</Badge>
            </div>
            <div className="h-3 rounded-full border bg-muted/30">
                <div className="h-full w-0 rounded-full bg-primary" />
            </div>
            <p className="text-xs text-muted-foreground">
                Aucun pourcentage n’est affiché sans objectif réel configuré.
            </p>
        </div>
    );
}

export default function Dashboard() {
    const { auth } = usePage<DashboardPageProps>().props;
    const commercialScope = auth.user.role === 'COMMERCIAL';

    const kpis: KpiCardProps[] = [
        {
            title: commercialScope
                ? 'Mon chiffre d’affaires'
                : 'Chiffre d’affaires',
            value: 'Aucune donnée',
            description: commercialScope
                ? 'Vue personnelle en attente de données réelles.'
                : 'Vue globale en attente de données réelles.',
            icon: TrendingUp,
            status: 'neutral',
        },
        {
            title: commercialScope ? 'Mes encaissements' : 'Encaissé',
            value: 'Aucune donnée',
            description: 'Aucun montant de paiement n’est simulé.',
            icon: WalletCards,
            status: 'success',
        },
        {
            title: 'Reste à payer',
            value: 'Aucune donnée',
            description: 'Les encours seront calculés côté serveur plus tard.',
            icon: CreditCard,
            status: 'warning',
        },
        {
            title: commercialScope ? 'Mes commandes' : 'Commandes',
            value: 'Aucune donnée',
            description: 'Aucun volume de commande fictif.',
            icon: ClipboardList,
            status: 'critical',
        },
    ];

    return (
        <>
            <Head title="Tableau de bord" />

            <div className="min-h-full bg-neutral-50/80 px-4 py-5 md:px-6 lg:px-8 dark:bg-background">
                <div className="mx-auto flex w-full max-w-7xl flex-col gap-6">
                    <section className="flex flex-col justify-between gap-4 md:flex-row md:items-end">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="text-2xl font-semibold text-foreground md:text-3xl">
                                    Tableau de bord
                                </h1>
                                <Badge
                                    variant="outline"
                                    className="border-red-200 bg-red-50 text-red-700 dark:border-red-950 dark:bg-red-950/40 dark:text-red-300"
                                >
                                    {commercialScope
                                        ? 'Périmètre personnel'
                                        : 'Vue entreprise'}
                                </Badge>
                            </div>
                            <p className="mt-2 text-sm text-muted-foreground">
                                Vue d’ensemble de l’activité
                            </p>
                        </div>

                        <button
                            type="button"
                            disabled
                            className="inline-flex h-9 w-fit items-center gap-2 rounded-md border bg-card px-3 text-sm text-muted-foreground shadow-xs disabled:cursor-not-allowed disabled:opacity-80"
                        >
                            <CalendarDays
                                className="size-4"
                                aria-hidden="true"
                            />
                            Aujourd’hui
                        </button>
                    </section>

                    <section
                        className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
                        aria-label="Indicateurs clés"
                    >
                        {kpis.map((kpi) => (
                            <KpiCard key={kpi.title} {...kpi} />
                        ))}
                    </section>

                    <section className="grid gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(320px,0.9fr)]">
                        <EmptySection
                            title="Évolution du chiffre d’affaires"
                            description="Graphique vide en attente de données réelles."
                            icon={BarChart3}
                        >
                            <ChartPlaceholder />
                        </EmptySection>

                        <EmptySection
                            title={
                                commercialScope
                                    ? 'Mon objectif'
                                    : 'Objectifs commerciaux'
                            }
                            description="Suivi préparé sans pourcentage fictif."
                            icon={Target}
                        >
                            <ObjectivePlaceholder
                                commercialScope={commercialScope}
                            />
                        </EmptySection>
                    </section>

                    <section className="grid gap-4 lg:grid-cols-2 xl:grid-cols-3">
                        <EmptySection
                            title="Performance commerciale"
                            description="Classements et comparaisons seront alimentés par les règles serveur."
                            icon={Gauge}
                        >
                            <EmptyState label="Aucune performance à afficher" />
                        </EmptySection>

                        <EmptySection
                            title="Réconciliation"
                            description="Alertes d’écart et statuts futurs."
                            icon={Scale}
                        >
                            <EmptyState label="Aucun écart signalé" />
                        </EmptySection>

                        <EmptySection
                            title="Activité récente"
                            description="Événements métier et audit à venir."
                            icon={ReceiptText}
                        >
                            <EmptyState label="Aucune activité récente" />
                        </EmptySection>
                    </section>

                    <section>
                        <EmptySection
                            title="Reste à payer / encours"
                            description="Synthèse prête pour les montants réels."
                            icon={CreditCard}
                        >
                            <EmptyState label="Aucun encours disponible" />
                        </EmptySection>
                    </section>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Tableau de bord',
            href: dashboard(),
        },
    ],
};
