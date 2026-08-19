import { Form, Head, Link } from '@inertiajs/react';
import { RotateCcw, Search, UserRoundPlus } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    archive as archiveExternalClient,
    index as externalClientsIndex,
    restore as restoreExternalClient,
    store as storeExternalClient,
    update as updateExternalClient,
} from '@/routes/external-clients';

type ExternalClient = {
    id: number;
    name: string;
    created_at: string | null;
    deleted_at: string | null;
};

type ExternalClientsPageProps = {
    externalClients: {
        data: ExternalClient[];
        from: number | null;
        to: number | null;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: {
        search: string;
        lifecycle: 'current' | 'archived' | 'all';
        sort: 'name' | 'created_at';
        direction: 'asc' | 'desc';
    };
    canManageExternalClients: boolean;
};

export default function ExternalClientsIndex({
    externalClients,
    filters,
    canManageExternalClients,
}: ExternalClientsPageProps) {
    const [editingId, setEditingId] = useState<number | null>(null);

    return (
        <>
            <Head title="Clients externes" />

            <div className="flex h-full max-w-full min-w-0 flex-1 flex-col gap-4 p-4">
                <div className="flex min-w-0 flex-col gap-1">
                    <h1 className="text-xl font-semibold">Clients externes</h1>
                    <p className="text-sm text-muted-foreground">
                        Répertoire partagé des clients externes.
                    </p>
                </div>

                <Form
                    {...externalClientsIndex.form()}
                    className="grid max-w-full min-w-0 grid-cols-1 gap-3 rounded-lg border border-sidebar-border/70 p-3 sm:grid-cols-2 lg:grid-cols-4 dark:border-sidebar-border"
                >
                    {({ processing }) => (
                        <>
                            <div className="grid min-w-0 gap-1.5">
                                <Label htmlFor="search">Recherche</Label>
                                <div className="relative min-w-0">
                                    <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                                    <Input
                                        id="search"
                                        name="search"
                                        defaultValue={filters.search}
                                        className="pl-8"
                                    />
                                </div>
                            </div>

                            <div className="grid min-w-0 gap-1.5">
                                <Label htmlFor="lifecycle">Cycle</Label>
                                <select
                                    id="lifecycle"
                                    name="lifecycle"
                                    defaultValue={filters.lifecycle}
                                    className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="current">Courants</option>
                                    <option value="archived">Archivés</option>
                                    <option value="all">Tous</option>
                                </select>
                            </div>

                            <div className="grid min-w-0 gap-1.5">
                                <Label htmlFor="sort">Tri</Label>
                                <select
                                    id="sort"
                                    name="sort"
                                    defaultValue={filters.sort}
                                    className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="name">Nom</option>
                                    <option value="created_at">Création</option>
                                </select>
                            </div>

                            <div className="grid min-w-0 gap-1.5">
                                <Label htmlFor="direction">Sens</Label>
                                <select
                                    id="direction"
                                    name="direction"
                                    defaultValue={filters.direction}
                                    className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="asc">Asc.</option>
                                    <option value="desc">Desc.</option>
                                </select>
                            </div>

                            <div className="flex min-w-0 items-end gap-2 sm:col-span-2 lg:col-span-4">
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Filtrer
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={externalClientsIndex()}>
                                        Réinitialiser
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <div className="max-w-full min-w-0 overflow-x-auto rounded-lg border border-sidebar-border/70 dark:border-sidebar-border">
                    <table className="w-full min-w-[32rem] text-left text-sm">
                        <thead className="border-b bg-muted/40 text-muted-foreground">
                            <tr>
                                <th className="px-3 py-2 font-medium">Nom</th>
                                <th className="px-3 py-2 font-medium">
                                    Statut
                                </th>
                                {canManageExternalClients && (
                                    <th className="px-3 py-2 text-right font-medium">
                                        Actions
                                    </th>
                                )}
                            </tr>
                        </thead>
                        <tbody>
                            {externalClients.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={
                                            canManageExternalClients ? 3 : 2
                                        }
                                        className="px-3 py-10 text-center text-muted-foreground"
                                    >
                                        Aucun client externe pour ces critères.
                                    </td>
                                </tr>
                            ) : (
                                externalClients.data.map((externalClient) => (
                                    <tr
                                        key={externalClient.id}
                                        className="border-b last:border-b-0"
                                    >
                                        <td className="px-3 py-2 font-medium">
                                            {canManageExternalClients &&
                                            editingId === externalClient.id ? (
                                                <Form
                                                    {...updateExternalClient.form(
                                                        externalClient.id,
                                                    )}
                                                    onSuccess={() =>
                                                        setEditingId(null)
                                                    }
                                                    className="flex min-w-0 items-start gap-2"
                                                >
                                                    {({
                                                        processing,
                                                        errors,
                                                    }) => (
                                                        <>
                                                            <div className="min-w-0 flex-1">
                                                                <Label
                                                                    className="sr-only"
                                                                    htmlFor={`name-${externalClient.id}`}
                                                                >
                                                                    Nom
                                                                </Label>
                                                                <Input
                                                                    id={`name-${externalClient.id}`}
                                                                    name="name"
                                                                    defaultValue={
                                                                        externalClient.name
                                                                    }
                                                                    required
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.name
                                                                    }
                                                                    className="mt-1"
                                                                />
                                                            </div>
                                                            <Button
                                                                type="submit"
                                                                size="sm"
                                                                disabled={
                                                                    processing
                                                                }
                                                            >
                                                                Enregistrer
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="sm"
                                                                onClick={() =>
                                                                    setEditingId(
                                                                        null,
                                                                    )
                                                                }
                                                            >
                                                                Annuler
                                                            </Button>
                                                        </>
                                                    )}
                                                </Form>
                                            ) : (
                                                externalClient.name
                                            )}
                                        </td>
                                        <td className="px-3 py-2">
                                            {externalClient.deleted_at
                                                ? 'Archivé'
                                                : 'Actif'}
                                        </td>
                                        {canManageExternalClients && (
                                            <td className="px-3 py-2">
                                                <div className="flex justify-end gap-2">
                                                    {externalClient.deleted_at ? (
                                                        <Form
                                                            {...restoreExternalClient.form(
                                                                externalClient.id,
                                                            )}
                                                        >
                                                            {({
                                                                processing,
                                                            }) => (
                                                                <Button
                                                                    variant="outline"
                                                                    size="sm"
                                                                    type="submit"
                                                                    disabled={
                                                                        processing
                                                                    }
                                                                >
                                                                    <RotateCcw />
                                                                    Restaurer
                                                                </Button>
                                                            )}
                                                        </Form>
                                                    ) : (
                                                        <>
                                                            <Button
                                                                variant="outline"
                                                                size="sm"
                                                                type="button"
                                                                onClick={() =>
                                                                    setEditingId(
                                                                        editingId ===
                                                                            externalClient.id
                                                                            ? null
                                                                            : externalClient.id,
                                                                    )
                                                                }
                                                            >
                                                                Modifier
                                                            </Button>
                                                            <Form
                                                                {...archiveExternalClient.form(
                                                                    externalClient.id,
                                                                )}
                                                            >
                                                                {({
                                                                    processing,
                                                                }) => (
                                                                    <Button
                                                                        variant="outline"
                                                                        size="sm"
                                                                        type="submit"
                                                                        disabled={
                                                                            processing
                                                                        }
                                                                    >
                                                                        Archiver
                                                                    </Button>
                                                                )}
                                                            </Form>
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        )}
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="flex min-w-0 flex-col gap-2 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                    <span>
                        {externalClients.total === 0
                            ? '0 client externe'
                            : `${externalClients.from ?? 0}-${externalClients.to ?? 0} sur ${externalClients.total}`}
                    </span>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={!externalClients.prev_page_url}
                            asChild
                        >
                            <Link
                                href={
                                    externalClients.prev_page_url ??
                                    externalClientsIndex()
                                }
                            >
                                Précédent
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={!externalClients.next_page_url}
                            asChild
                        >
                            <Link
                                href={
                                    externalClients.next_page_url ??
                                    externalClientsIndex()
                                }
                            >
                                Suivant
                            </Link>
                        </Button>
                    </div>
                </div>

                {canManageExternalClients && (
                    <section className="grid max-w-full min-w-0 gap-4 rounded-lg border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                        <div className="flex items-center gap-2">
                            <UserRoundPlus className="size-5" />
                            <h2 className="text-base font-semibold">
                                Créer un client externe
                            </h2>
                        </div>

                        <Form
                            {...storeExternalClient.form()}
                            resetOnSuccess
                            className="grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid min-w-0 gap-1.5">
                                        <Label htmlFor="external-client-name">
                                            Nom
                                        </Label>
                                        <Input
                                            id="external-client-name"
                                            name="name"
                                            required
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="sm:col-span-2 xl:col-span-3">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            Créer
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </section>
                )}
            </div>
        </>
    );
}

ExternalClientsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Clients externes',
            href: externalClientsIndex(),
        },
    ],
};
