import { Form, Head, usePage } from '@inertiajs/react';
import { UserRoundPlus } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    deactivate as deactivateUser,
    index as usersIndex,
    reactivate as reactivateUser,
    store as storeUser,
    update as updateUser,
} from '@/routes/admin/users';
import type { Auth } from '@/types';

type ManagedUser = {
    id: number;
    name: string;
    email: string;
    role: 'ADMIN' | 'COMMERCIAL' | null;
    is_active: boolean;
    created_at: string | null;
    updated_at: string | null;
};

type PageProps = {
    auth: Auth;
};

const SELECT_CLASSES =
    'h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm';

function roleLabel(role: ManagedUser['role']): string {
    if (role === 'ADMIN') {
        return 'Administrateur';
    }

    if (role === 'COMMERCIAL') {
        return 'Commercial';
    }

    return 'Sans rôle';
}

export default function AdminUsersIndex({ users }: { users: ManagedUser[] }) {
    const { auth } = usePage<PageProps>().props;
    const [showCreateForm, setShowCreateForm] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);

    return (
        <>
            <Head title="Utilisateurs" />

            <div className="flex h-full max-w-full min-w-0 flex-1 flex-col gap-4 p-4">
                <div className="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div className="flex min-w-0 flex-col gap-1">
                        <h1 className="text-xl font-semibold">Utilisateurs</h1>
                        <p className="text-sm text-muted-foreground">
                            Comptes internes et rôles applicatifs.
                        </p>
                    </div>

                    <Button
                        type="button"
                        onClick={() => {
                            setShowCreateForm((previous) => !previous);
                            setEditingId(null);
                        }}
                    >
                        <UserRoundPlus />
                        {showCreateForm ? 'Fermer' : 'Ajouter un utilisateur'}
                    </Button>
                </div>

                {showCreateForm && (
                    <section className="grid max-w-full min-w-0 gap-4 rounded-lg border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                        <h2 className="text-base font-semibold">
                            Ajouter un utilisateur
                        </h2>

                        <Form
                            {...storeUser.form()}
                            errorBag="createUser"
                            resetOnSuccess
                            onSuccess={() => setShowCreateForm(false)}
                            className="grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid min-w-0 gap-1.5">
                                        <Label htmlFor="create-name">Nom</Label>
                                        <Input
                                            id="create-name"
                                            name="name"
                                            autoComplete="name"
                                            required
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="grid min-w-0 gap-1.5">
                                        <Label htmlFor="create-email">
                                            E-mail
                                        </Label>
                                        <Input
                                            id="create-email"
                                            name="email"
                                            type="email"
                                            autoComplete="username"
                                            required
                                        />
                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="grid min-w-0 gap-1.5">
                                        <Label htmlFor="create-role">
                                            Rôle
                                        </Label>
                                        <select
                                            id="create-role"
                                            name="role"
                                            defaultValue="COMMERCIAL"
                                            required
                                            className={SELECT_CLASSES}
                                        >
                                            <option value="COMMERCIAL">
                                                Commercial
                                            </option>
                                            <option value="ADMIN">
                                                Administrateur
                                            </option>
                                        </select>
                                        <InputError message={errors.role} />
                                    </div>

                                    <div className="grid min-w-0 gap-1.5">
                                        <Label htmlFor="create-password">
                                            Mot de passe
                                        </Label>
                                        <PasswordInput
                                            id="create-password"
                                            name="password"
                                            autoComplete="new-password"
                                            required
                                        />
                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="grid min-w-0 gap-1.5">
                                        <Label htmlFor="create-password-confirmation">
                                            Confirmation du mot de passe
                                        </Label>
                                        <PasswordInput
                                            id="create-password-confirmation"
                                            name="password_confirmation"
                                            autoComplete="new-password"
                                            required
                                        />
                                        <InputError
                                            message={
                                                errors.password_confirmation
                                            }
                                        />
                                    </div>

                                    <div className="flex min-w-0 items-end gap-2 sm:col-span-2 xl:col-span-3">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            Enregistrer
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() =>
                                                setShowCreateForm(false)
                                            }
                                        >
                                            Annuler
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </section>
                )}

                <div className="max-w-full min-w-0 overflow-x-auto rounded-lg border border-sidebar-border/70 dark:border-sidebar-border">
                    <table className="w-full min-w-[44rem] text-left text-sm">
                        <thead className="border-b bg-muted/40 text-muted-foreground">
                            <tr>
                                <th className="px-3 py-2 font-medium">Nom</th>
                                <th className="px-3 py-2 font-medium">
                                    E-mail
                                </th>
                                <th className="px-3 py-2 font-medium">Rôle</th>
                                <th className="px-3 py-2 font-medium">
                                    Statut
                                </th>
                                <th className="px-3 py-2 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {users.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-3 py-10 text-center text-muted-foreground"
                                    >
                                        Aucun utilisateur interne.
                                    </td>
                                </tr>
                            ) : (
                                users.map((user) => {
                                    const isSelf = user.id === auth.user.id;
                                    const isEditing = editingId === user.id;

                                    if (isEditing) {
                                        return (
                                            <tr
                                                key={user.id}
                                                className="border-b last:border-b-0"
                                            >
                                                <td colSpan={5} className="p-3">
                                                    <Form
                                                        {...updateUser.form(
                                                            user.id,
                                                        )}
                                                        errorBag={`updateUser-${user.id}`}
                                                        onSuccess={() =>
                                                            setEditingId(null)
                                                        }
                                                        className="grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-4"
                                                    >
                                                        {({
                                                            processing,
                                                            errors,
                                                        }) => (
                                                            <>
                                                                <div className="grid min-w-0 gap-1.5">
                                                                    <Label
                                                                        htmlFor={`name-${user.id}`}
                                                                    >
                                                                        Nom
                                                                    </Label>
                                                                    <Input
                                                                        id={`name-${user.id}`}
                                                                        name="name"
                                                                        defaultValue={
                                                                            user.name
                                                                        }
                                                                        required
                                                                    />
                                                                    <InputError
                                                                        message={
                                                                            errors.name
                                                                        }
                                                                    />
                                                                </div>

                                                                <div className="grid min-w-0 gap-1.5">
                                                                    <Label
                                                                        htmlFor={`email-${user.id}`}
                                                                    >
                                                                        E-mail
                                                                    </Label>
                                                                    <Input
                                                                        id={`email-${user.id}`}
                                                                        name="email"
                                                                        type="email"
                                                                        defaultValue={
                                                                            user.email
                                                                        }
                                                                        required
                                                                    />
                                                                    <InputError
                                                                        message={
                                                                            errors.email
                                                                        }
                                                                    />
                                                                </div>

                                                                <div className="grid min-w-0 gap-1.5">
                                                                    <Label
                                                                        htmlFor={`role-${user.id}`}
                                                                    >
                                                                        Rôle
                                                                    </Label>
                                                                    <select
                                                                        id={`role-${user.id}`}
                                                                        name="role"
                                                                        defaultValue={
                                                                            user.role ??
                                                                            'COMMERCIAL'
                                                                        }
                                                                        required
                                                                        className={
                                                                            SELECT_CLASSES
                                                                        }
                                                                    >
                                                                        {isSelf ? (
                                                                            <option value="ADMIN">
                                                                                Administrateur
                                                                            </option>
                                                                        ) : (
                                                                            <>
                                                                                <option value="COMMERCIAL">
                                                                                    Commercial
                                                                                </option>
                                                                                <option value="ADMIN">
                                                                                    Administrateur
                                                                                </option>
                                                                            </>
                                                                        )}
                                                                    </select>
                                                                    <InputError
                                                                        message={
                                                                            errors.role
                                                                        }
                                                                    />
                                                                    {isSelf && (
                                                                        <p className="text-xs text-muted-foreground">
                                                                            Vous
                                                                            ne
                                                                            pouvez
                                                                            pas
                                                                            retirer
                                                                            votre
                                                                            propre
                                                                            rôle
                                                                            administrateur.
                                                                        </p>
                                                                    )}
                                                                </div>

                                                                <div className="flex min-w-0 items-end gap-2">
                                                                    <Button
                                                                        type="submit"
                                                                        size="sm"
                                                                        disabled={
                                                                            processing
                                                                        }
                                                                    >
                                                                        {processing && (
                                                                            <Spinner />
                                                                        )}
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
                                                                </div>
                                                            </>
                                                        )}
                                                    </Form>
                                                </td>
                                            </tr>
                                        );
                                    }

                                    return (
                                        <tr
                                            key={user.id}
                                            className="border-b last:border-b-0"
                                        >
                                            <td className="px-3 py-2 font-medium">
                                                {user.name}
                                                {isSelf && (
                                                    <span className="ml-2 text-xs text-muted-foreground">
                                                        (vous)
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-3 py-2">
                                                {user.email}
                                            </td>
                                            <td className="px-3 py-2">
                                                {roleLabel(user.role)}
                                            </td>
                                            <td className="px-3 py-2">
                                                {user.is_active
                                                    ? 'Actif'
                                                    : 'Inactif'}
                                            </td>
                                            <td className="px-3 py-2">
                                                <div className="flex justify-end gap-2">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => {
                                                            setEditingId(
                                                                user.id,
                                                            );
                                                            setShowCreateForm(
                                                                false,
                                                            );
                                                        }}
                                                    >
                                                        Modifier
                                                    </Button>

                                                    {user.is_active ? (
                                                        <Form
                                                            {...deactivateUser.form(
                                                                user.id,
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
                                                                        processing ||
                                                                        isSelf
                                                                    }
                                                                    title={
                                                                        isSelf
                                                                            ? 'Vous ne pouvez pas désactiver votre propre compte.'
                                                                            : undefined
                                                                    }
                                                                >
                                                                    Désactiver
                                                                </Button>
                                                            )}
                                                        </Form>
                                                    ) : (
                                                        <Form
                                                            {...reactivateUser.form(
                                                                user.id,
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
                                                                    Réactiver
                                                                </Button>
                                                            )}
                                                        </Form>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

AdminUsersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Utilisateurs',
            href: usersIndex(),
        },
    ],
};
