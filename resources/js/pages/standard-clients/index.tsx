import { Form, Head, Link } from '@inertiajs/react';
import { RotateCcw, Search, UsersRound } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    archive as archiveStandardClient,
    index as standardClientsIndex,
    restore as restoreStandardClient,
    store as storeStandardClient,
    update as updateStandardClient,
} from '@/routes/standard-clients';

type Commercial = {
    id: number;
    name: string;
    is_active: boolean;
};

type StandardClient = {
    id: number;
    name: string;
    commercial_id: number;
    commercial_name: string | null;
    commercial_is_active: boolean | null;
    created_at: string | null;
    deleted_at: string | null;
};

type StandardClientsPageProps = {
    standardClients: {
        data: StandardClient[];
        from: number | null;
        to: number | null;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: {
        search: string;
        commercial: string;
        lifecycle: 'current' | 'archived' | 'all';
        sort: 'name' | 'created_at';
        direction: 'asc' | 'desc';
    };
    commercials: Commercial[];
    isAdmin: boolean;
};

export default function StandardClientsIndex({
    standardClients,
    filters,
    commercials,
    isAdmin,
}: StandardClientsPageProps) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const canCreate = !isAdmin || commercials.length > 0;

    return (
        <>
            <Head title="Clients" />

            <div className="flex h-full max-w-full min-w-0 flex-1 flex-col gap-4 p-4">
                <div className="flex min-w-0 flex-col gap-1">
                    <h1 className="text-xl font-semibold">Clients</h1>
                    <p className="text-sm text-muted-foreground">
                        {isAdmin
                            ? 'Tous les clients standards et leur commercial responsable.'
                            : 'Vos clients standards.'}
                    </p>
                </div>

                <Form
                    {...standardClientsIndex.form()}
                    className="grid max-w-full min-w-0 grid-cols-1 gap-3 rounded-lg border border-sidebar-border/70 p-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 dark:border-sidebar-border"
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

                            {isAdmin && (
                                <div className="grid min-w-0 gap-1.5">
                                    <Label htmlFor="commercial">
                                        Commercial
                                    </Label>
                                    <select
                                        id="commercial"
                                        name="commercial"
                                        defaultValue={filters.commercial}
                                        className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        <option value="">Tous</option>
                                        {commercials.map((commercial) => (
                                            <option
                                                key={commercial.id}
                                                value={commercial.id}
                                            >
                                                {commercial.name}
                                                {commercial.is_active
                                                    ? ''
                                                    : ' (inactif)'}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}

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

                            <div className="flex min-w-0 items-end gap-2">
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Filtrer
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={standardClientsIndex()}>
                                        Réinitialiser
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <div className="max-w-full min-w-0 overflow-x-auto rounded-lg border border-sidebar-border/70 dark:border-sidebar-border">
                    <table className="w-full min-w-[40rem] text-left text-sm">
                        <thead className="border-b bg-muted/40 text-muted-foreground">
                            <tr>
                                <th className="px-3 py-2 font-medium">Nom</th>
                                <th className="px-3 py-2 font-medium">
                                    Commercial
                                </th>
                                <th className="px-3 py-2 font-medium">
                                    Statut
                                </th>
                                <th className="px-3 py-2 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {standardClients.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="px-3 py-10 text-center text-muted-foreground"
                                    >
                                        Aucun client pour ces critères.
                                    </td>
                                </tr>
                            ) : (
                                standardClients.data.map((standardClient) => (
                                    <tr
                                        key={standardClient.id}
                                        className="border-b last:border-b-0"
                                    >
                                        <td className="px-3 py-2 font-medium">
                                            {editingId === standardClient.id ? (
                                                <Form
                                                    {...updateStandardClient.form(
                                                        standardClient.id,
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
                                                                    htmlFor={`name-${standardClient.id}`}
                                                                >
                                                                    Nom
                                                                </Label>
                                                                <Input
                                                                    id={`name-${standardClient.id}`}
                                                                    name="name"
                                                                    defaultValue={
                                                                        standardClient.name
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
                                                standardClient.name
                                            )}
                                        </td>
                                        <td className="px-3 py-2">
                                            {standardClient.commercial_name}
                                            {standardClient.commercial_is_active ===
                                            false
                                                ? ' (inactif)'
                                                : ''}
                                        </td>
                                        <td className="px-3 py-2">
                                            {standardClient.deleted_at
                                                ? 'Archivé'
                                                : 'Actif'}
                                        </td>
                                        <td className="px-3 py-2">
                                            <div className="flex justify-end gap-2">
                                                {standardClient.deleted_at ? (
                                                    <Form
                                                        {...restoreStandardClient.form(
                                                            standardClient.id,
                                                        )}
                                                    >
                                                        {({ processing }) => (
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
                                                                        standardClient.id
                                                                        ? null
                                                                        : standardClient.id,
                                                                )
                                                            }
                                                        >
                                                            Modifier
                                                        </Button>
                                                        <Form
                                                            {...archiveStandardClient.form(
                                                                standardClient.id,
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
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="flex min-w-0 flex-col gap-2 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                    <span>
                        {standardClients.total === 0
                            ? '0 client'
                            : `${standardClients.from ?? 0}-${standardClients.to ?? 0} sur ${standardClients.total}`}
                    </span>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={!standardClients.prev_page_url}
                            asChild
                        >
                            <Link
                                href={
                                    standardClients.prev_page_url ??
                                    standardClientsIndex()
                                }
                            >
                                Précédent
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={!standardClients.next_page_url}
                            asChild
                        >
                            <Link
                                href={
                                    standardClients.next_page_url ??
                                    standardClientsIndex()
                                }
                            >
                                Suivant
                            </Link>
                        </Button>
                    </div>
                </div>

                <section className="grid max-w-full min-w-0 gap-4 rounded-lg border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <div className="flex items-center gap-2">
                        <UsersRound className="size-5" />
                        <h2 className="text-base font-semibold">
                            Créer un client
                        </h2>
                    </div>

                    <Form
                        {...storeStandardClient.form()}
                        resetOnSuccess
                        className="grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-3"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid min-w-0 gap-1.5">
                                    <Label htmlFor="client-name">Nom</Label>
                                    <Input
                                        id="client-name"
                                        name="name"
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                {isAdmin && (
                                    <div className="grid min-w-0 gap-1.5">
                                        <Label htmlFor="client-commercial">
                                            Commercial
                                        </Label>
                                        <select
                                            id="client-commercial"
                                            name="commercial_id"
                                            required
                                            className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                        >
                                            <option value="">
                                                Sélectionner
                                            </option>
                                            {commercials.map((commercial) => (
                                                <option
                                                    key={commercial.id}
                                                    value={commercial.id}
                                                >
                                                    {commercial.name}
                                                    {commercial.is_active
                                                        ? ''
                                                        : ' (inactif)'}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.commercial_id}
                                        />
                                    </div>
                                )}

                                <div className="sm:col-span-2 xl:col-span-3">
                                    <Button
                                        type="submit"
                                        disabled={processing || !canCreate}
                                    >
                                        {processing && <Spinner />}
                                        Créer
                                    </Button>
                                    {isAdmin && commercials.length === 0 && (
                                        <p className="mt-2 text-sm text-muted-foreground">
                                            Aucun commercial disponible. Créez
                                            d&apos;abord un utilisateur
                                            commercial.
                                        </p>
                                    )}
                                </div>
                            </>
                        )}
                    </Form>
                </section>
            </div>
        </>
    );
}

StandardClientsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Clients',
            href: standardClientsIndex(),
        },
    ],
};
