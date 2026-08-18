import { Head, Link, usePage } from '@inertiajs/react';
import { dashboard, login } from '@/routes';
import type { User } from '@/types';

type WelcomePageProps = {
    auth: {
        user: User | null;
    };
};

const systemCards = ['Ventes', 'Clients', 'Paiements', 'Opérations'];

export default function Welcome() {
    const { auth } = usePage<WelcomePageProps>().props;
    const isAuthenticated = Boolean(auth.user);
    const primaryHref = isAuthenticated ? dashboard() : login();
    const primaryLabel = isAuthenticated
        ? 'Accéder au tableau de bord'
        : 'Se connecter';

    return (
        <>
            <Head title="Accueil" />

            <main className="relative min-h-svh overflow-hidden bg-neutral-950 text-white dark:bg-neutral-950">
                <style>
                    {`
                        @keyframes cp-float {
                            0%, 100% { transform: translate3d(0, 0, 0); }
                            50% { transform: translate3d(0, -14px, 0); }
                        }

                        @keyframes cp-float-delayed {
                            0%, 100% { transform: translate3d(0, 0, 0); }
                            50% { transform: translate3d(10px, 12px, 0); }
                        }

                        @keyframes cp-pulse {
                            0%, 100% { opacity: 0.42; transform: scale(1); }
                            50% { opacity: 0.9; transform: scale(1.08); }
                        }

                        @keyframes cp-scan {
                            0% { transform: translateX(-35%); opacity: 0; }
                            20%, 70% { opacity: 1; }
                            100% { transform: translateX(135%); opacity: 0; }
                        }

                        .cp-float { animation: cp-float 7s ease-in-out infinite; }
                        .cp-float-delayed { animation: cp-float-delayed 9s ease-in-out infinite; }
                        .cp-pulse { animation: cp-pulse 3.5s ease-in-out infinite; }
                        .cp-scan { animation: cp-scan 5.5s ease-in-out infinite; }

                        @media (prefers-reduced-motion: reduce) {
                            .cp-float,
                            .cp-float-delayed,
                            .cp-pulse,
                            .cp-scan {
                                animation: none !important;
                                transform: none !important;
                            }
                        }
                    `}
                </style>

                <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_20%_15%,rgba(220,38,38,0.22),transparent_34%),radial-gradient(circle_at_82%_18%,rgba(148,163,184,0.18),transparent_30%),linear-gradient(135deg,rgba(15,23,42,0.88),rgba(23,23,23,0.96)_48%,rgba(7,7,7,1))]" />
                <div className="pointer-events-none absolute inset-0 bg-[linear-gradient(rgba(255,255,255,0.055)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,0.055)_1px,transparent_1px)] bg-[size:72px_72px] opacity-25" />

                <div className="relative mx-auto flex min-h-svh w-full max-w-7xl flex-col px-6 py-6 sm:px-8 lg:px-10">
                    <header className="flex items-center justify-between gap-4">
                        <div className="flex items-center gap-3">
                            <div className="flex size-10 items-center justify-center rounded-lg bg-red-600 text-sm font-semibold text-white shadow-lg shadow-red-950/40">
                                CP
                            </div>
                            <div>
                                <p className="text-sm font-semibold">
                                    COQ PLUS
                                </p>
                                <p className="text-xs text-white/58">
                                    Gestion commerciale intelligente
                                </p>
                            </div>
                        </div>
                        <p className="hidden text-sm text-white/58 sm:block">
                            Plateforme interne Coq Plus
                        </p>
                    </header>

                    <section className="grid flex-1 items-center gap-10 py-10 sm:py-14 lg:grid-cols-[minmax(0,0.9fr)_minmax(460px,1.1fr)] lg:gap-14">
                        <div className="max-w-2xl">
                            <p className="mb-5 inline-flex rounded-full border border-white/12 bg-white/6 px-4 py-2 text-sm text-white/72 shadow-sm">
                                Plateforme interne Coq Plus
                            </p>
                            <h1 className="text-4xl leading-tight font-semibold text-balance sm:text-5xl lg:text-6xl">
                                Pilotez votre activité. Simplement.
                            </h1>
                            <p className="mt-6 max-w-xl text-base leading-8 text-white/68 sm:text-lg">
                                Centralisez vos ventes, clients, paiements et
                                opérations dans un espace sécurisé.
                            </p>
                            <div className="mt-9 flex flex-col gap-4 sm:flex-row sm:items-center">
                                <Link
                                    href={primaryHref}
                                    className="inline-flex min-h-12 items-center justify-center rounded-md bg-red-600 px-6 text-sm font-semibold text-white shadow-xl shadow-red-950/35 transition hover:bg-red-500 focus-visible:ring-2 focus-visible:ring-red-300 focus-visible:ring-offset-2 focus-visible:ring-offset-neutral-950 focus-visible:outline-none"
                                >
                                    {primaryLabel}
                                </Link>
                                <p className="text-sm text-white/52">
                                    Accès sécurisé réservé aux équipes
                                    autorisées.
                                </p>
                            </div>
                        </div>

                        <div
                            className="relative min-h-[360px] sm:min-h-[440px] lg:min-h-[560px]"
                            aria-hidden="true"
                        >
                            <div className="absolute inset-0 rounded-[2rem] border border-white/10 bg-white/[0.045] shadow-2xl shadow-black/35 backdrop-blur-xl" />
                            <div className="absolute inset-4 rounded-[1.55rem] border border-white/8 bg-neutral-950/55" />
                            <div className="absolute inset-x-8 top-8 flex items-center justify-between border-b border-white/10 pb-5">
                                <div className="flex items-center gap-2">
                                    <span className="size-2.5 rounded-full bg-red-500" />
                                    <span className="size-2.5 rounded-full bg-white/24" />
                                    <span className="size-2.5 rounded-full bg-white/24" />
                                </div>
                                <div className="h-2 w-28 rounded-full bg-white/16" />
                            </div>

                            <div className="absolute inset-x-8 top-24 grid gap-3 sm:grid-cols-4">
                                {systemCards.map((card, index) => (
                                    <div
                                        key={card}
                                        className="rounded-xl border border-white/10 bg-white/[0.065] p-3"
                                    >
                                        <div className="mb-3 flex items-center justify-between">
                                            <span className="text-xs text-white/54">
                                                {card}
                                            </span>
                                            <span
                                                className={`size-2 rounded-full ${index === 0 ? 'bg-red-500' : 'bg-white/28'}`}
                                            />
                                        </div>
                                        <div className="space-y-2">
                                            <div className="h-2 rounded-full bg-white/18" />
                                            <div className="h-2 w-2/3 rounded-full bg-white/10" />
                                        </div>
                                    </div>
                                ))}
                            </div>

                            <div className="cp-float absolute top-[48%] left-8 w-[74%] rounded-2xl border border-white/12 bg-neutral-900/95 p-5 shadow-2xl shadow-black/40 sm:left-10 sm:w-[68%]">
                                <div className="mb-5 flex items-center justify-between">
                                    <div>
                                        <div className="mb-2 h-2.5 w-32 rounded-full bg-white/24" />
                                        <div className="h-2 w-20 rounded-full bg-white/12" />
                                    </div>
                                    <div className="rounded-full border border-red-400/40 bg-red-500/12 px-3 py-1 text-xs text-red-100">
                                        Sécurisé
                                    </div>
                                </div>
                                <svg
                                    viewBox="0 0 360 130"
                                    className="h-28 w-full text-red-500"
                                    fill="none"
                                >
                                    <path
                                        d="M8 105 C 58 76, 82 82, 118 54 S 188 40, 222 62 284 92, 352 28"
                                        stroke="currentColor"
                                        strokeWidth="5"
                                        strokeLinecap="round"
                                    />
                                    <path
                                        d="M8 105 C 58 76, 82 82, 118 54 S 188 40, 222 62 284 92, 352 28"
                                        stroke="white"
                                        strokeOpacity="0.24"
                                        strokeWidth="12"
                                        strokeLinecap="round"
                                    />
                                </svg>
                            </div>

                            <div className="cp-float-delayed absolute right-6 bottom-9 w-[58%] rounded-2xl border border-white/12 bg-white/[0.075] p-4 shadow-xl shadow-black/35 backdrop-blur-md sm:right-10 sm:w-[44%]">
                                <div className="mb-4 flex items-center justify-between">
                                    <div className="h-2.5 w-24 rounded-full bg-white/22" />
                                    <div className="cp-pulse size-3 rounded-full bg-red-400" />
                                </div>
                                <div className="space-y-3">
                                    <div className="h-2.5 rounded-full bg-white/18" />
                                    <div className="h-2.5 w-5/6 rounded-full bg-white/12" />
                                    <div className="h-2.5 w-2/3 rounded-full bg-white/12" />
                                </div>
                            </div>

                            <div className="absolute top-[34%] right-5 h-40 w-16 rounded-full border border-red-400/20 bg-red-500/10 blur-2xl" />
                            <div className="cp-scan absolute top-1/2 left-8 h-px w-2/3 bg-gradient-to-r from-transparent via-red-300/80 to-transparent" />
                        </div>
                    </section>
                </div>
            </main>
        </>
    );
}
