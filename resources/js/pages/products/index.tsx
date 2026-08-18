import { Form, Head, Link } from '@inertiajs/react';
import { History, Package, RotateCcw, Search } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    archive as archiveCategory,
    restore as restoreCategory,
    store as storeCategory,
} from '@/routes/admin/categories';
import {
    archive as archiveProductUnit,
    restore as restoreProductUnit,
    store as storeProductUnit,
} from '@/routes/admin/product-units';
import {
    archive as archiveProduct,
    deactivate as deactivateProduct,
    priceHistory,
    reactivate as reactivateProduct,
    restore as restoreProduct,
    store as storeProduct,
} from '@/routes/admin/products';
import { index as productsIndex } from '@/routes/products';

type CatalogueReference = {
    id: number;
    name: string;
    deleted_at?: string | null;
};

type Product = {
    id: number;
    name: string;
    category_id: number;
    category_name: string | null;
    product_unit_id: number;
    product_unit_name: string | null;
    reference_price: string;
    is_active: boolean;
    suivi_stock: boolean;
    created_at: string | null;
    updated_at: string | null;
    deleted_at: string | null;
};

type ProductsPageProps = {
    products: {
        data: Product[];
        from: number | null;
        to: number | null;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: {
        search: string;
        category: string;
        unit: string;
        status: 'active' | 'inactive' | 'all';
        lifecycle: 'current' | 'archived' | 'all';
        stock: 'tracked' | 'untracked' | 'all';
        min_price: string;
        max_price: string;
        sort: 'name' | 'reference_price' | 'created_at';
        direction: 'asc' | 'desc';
    };
    categories: CatalogueReference[];
    productUnits: CatalogueReference[];
    adminCategories: CatalogueReference[];
    adminProductUnits: CatalogueReference[];
    canManageProducts: boolean;
};

export default function ProductsIndex({
    products,
    filters,
    categories,
    productUnits,
    adminCategories,
    adminProductUnits,
    canManageProducts,
}: ProductsPageProps) {
    const canCreateProducts = categories.length > 0 && productUnits.length > 0;

    return (
        <>
            <Head title="Produits" />

            <div className="flex h-full max-w-full min-w-0 flex-1 flex-col gap-4 p-4">
                <div className="flex min-w-0 flex-col gap-1">
                    <h1 className="text-xl font-semibold">Produits</h1>
                    <p className="text-sm text-muted-foreground">
                        Catalogue interne et prix de référence actuels.
                    </p>
                </div>

                <Form
                    {...productsIndex.form()}
                    className="grid max-w-full min-w-0 grid-cols-1 gap-3 rounded-lg border border-sidebar-border/70 p-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-6 dark:border-sidebar-border"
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
                                <Label htmlFor="category">Catégorie</Label>
                                <select
                                    id="category"
                                    name="category"
                                    defaultValue={filters.category}
                                    className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="">Toutes</option>
                                    {categories.map((category) => (
                                        <option
                                            key={category.id}
                                            value={category.id}
                                        >
                                            {category.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid min-w-0 gap-1.5">
                                <Label htmlFor="unit">Unité</Label>
                                <select
                                    id="unit"
                                    name="unit"
                                    defaultValue={filters.unit}
                                    className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="">Toutes</option>
                                    {productUnits.map((unit) => (
                                        <option key={unit.id} value={unit.id}>
                                            {unit.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            {canManageProducts && (
                                <div className="grid min-w-0 gap-1.5">
                                    <Label htmlFor="status">Statut</Label>
                                    <select
                                        id="status"
                                        name="status"
                                        defaultValue={filters.status}
                                        className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        <option value="all">Tous</option>
                                        <option value="active">Actifs</option>
                                        <option value="inactive">
                                            Inactifs
                                        </option>
                                    </select>
                                </div>
                            )}
                            {canManageProducts && (
                                <div className="grid min-w-0 gap-1.5">
                                    <Label htmlFor="lifecycle">Cycle</Label>
                                    <select
                                        id="lifecycle"
                                        name="lifecycle"
                                        defaultValue={filters.lifecycle}
                                        className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        <option value="current">
                                            Courants
                                        </option>
                                        <option value="archived">
                                            Archivés
                                        </option>
                                        <option value="all">Tous</option>
                                    </select>
                                </div>
                            )}
                            <div className="grid min-w-0 gap-1.5">
                                <Label htmlFor="stock">Stock</Label>
                                <select
                                    id="stock"
                                    name="stock"
                                    defaultValue={filters.stock}
                                    className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="all">Tous</option>
                                    <option value="tracked">Suivi</option>
                                    <option value="untracked">Non suivi</option>
                                </select>
                            </div>
                            <div className="grid min-w-0 gap-1.5">
                                <Label htmlFor="min-price">Prix min.</Label>
                                <Input
                                    id="min-price"
                                    name="min_price"
                                    defaultValue={filters.min_price}
                                    inputMode="decimal"
                                    placeholder="0.00"
                                />
                            </div>
                            <div className="grid min-w-0 gap-1.5">
                                <Label htmlFor="max-price">Prix max.</Label>
                                <Input
                                    id="max-price"
                                    name="max_price"
                                    defaultValue={filters.max_price}
                                    inputMode="decimal"
                                    placeholder="0.00"
                                />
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
                                    <option value="reference_price">
                                        Prix
                                    </option>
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
                                    <Link href={productsIndex()}>
                                        Réinitialiser
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <div className="max-w-full min-w-0 overflow-x-auto rounded-lg border border-sidebar-border/70 dark:border-sidebar-border">
                    <table className="w-full min-w-[48rem] text-left text-sm">
                        <thead className="border-b bg-muted/40 text-muted-foreground">
                            <tr>
                                <th className="px-3 py-2 font-medium">Nom</th>
                                <th className="px-3 py-2 font-medium">
                                    Catégorie
                                </th>
                                <th className="px-3 py-2 font-medium">Unité</th>
                                <th className="px-3 py-2 font-medium">
                                    Prix référence
                                </th>
                                <th className="px-3 py-2 font-medium">Stock</th>
                                <th className="px-3 py-2 font-medium">
                                    Statut
                                </th>
                                {canManageProducts && (
                                    <th className="px-3 py-2 text-right font-medium">
                                        Actions
                                    </th>
                                )}
                            </tr>
                        </thead>
                        <tbody>
                            {products.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={canManageProducts ? 7 : 6}
                                        className="px-3 py-10 text-center text-muted-foreground"
                                    >
                                        Aucun produit dans le catalogue.
                                    </td>
                                </tr>
                            ) : (
                                products.data.map((product) => (
                                    <tr
                                        key={product.id}
                                        className="border-b last:border-b-0"
                                    >
                                        <td className="px-3 py-2 font-medium">
                                            {product.name}
                                        </td>
                                        <td className="px-3 py-2">
                                            {product.category_name}
                                        </td>
                                        <td className="px-3 py-2">
                                            {product.product_unit_name}
                                        </td>
                                        <td className="px-3 py-2">
                                            {product.reference_price} MAD
                                        </td>
                                        <td className="px-3 py-2">
                                            {product.suivi_stock
                                                ? 'Suivi'
                                                : 'Non suivi'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {product.deleted_at
                                                ? 'Archivé'
                                                : product.is_active
                                                  ? 'Actif'
                                                  : 'Inactif'}
                                        </td>
                                        {canManageProducts && (
                                            <td className="px-3 py-2">
                                                <div className="flex justify-end gap-2">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={priceHistory(
                                                                product.id,
                                                            )}
                                                        >
                                                            <History />
                                                            Prix
                                                        </Link>
                                                    </Button>
                                                    {product.deleted_at ? (
                                                        <Form
                                                            {...restoreProduct.form(
                                                                product.id,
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
                                                            <Form
                                                                {...(product.is_active
                                                                    ? deactivateProduct.form(
                                                                          product.id,
                                                                      )
                                                                    : reactivateProduct.form(
                                                                          product.id,
                                                                      ))}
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
                                                                        {product.is_active
                                                                            ? 'Désactiver'
                                                                            : 'Réactiver'}
                                                                    </Button>
                                                                )}
                                                            </Form>
                                                            <Form
                                                                {...archiveProduct.form(
                                                                    product.id,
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
                        {products.total === 0
                            ? '0 produit'
                            : `${products.from ?? 0}-${products.to ?? 0} sur ${products.total}`}
                    </span>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={!products.prev_page_url}
                            asChild
                        >
                            <Link
                                href={products.prev_page_url ?? productsIndex()}
                            >
                                Précédent
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={!products.next_page_url}
                            asChild
                        >
                            <Link
                                href={products.next_page_url ?? productsIndex()}
                            >
                                Suivant
                            </Link>
                        </Button>
                    </div>
                </div>

                {canManageProducts && (
                    <>
                        <section className="grid max-w-full min-w-0 gap-4 rounded-lg border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                            <div className="flex items-center gap-2">
                                <Package className="size-5" />
                                <h2 className="text-base font-semibold">
                                    Créer un produit
                                </h2>
                            </div>
                            <Form
                                {...storeProduct.form()}
                                resetOnSuccess
                                className="grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-3"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid min-w-0 gap-1.5">
                                            <Label htmlFor="product-name">
                                                Nom
                                            </Label>
                                            <Input
                                                id="product-name"
                                                name="name"
                                                required
                                            />
                                            <InputError message={errors.name} />
                                        </div>
                                        <div className="grid min-w-0 gap-1.5">
                                            <Label htmlFor="product-category">
                                                Catégorie
                                            </Label>
                                            <select
                                                id="product-category"
                                                name="category_id"
                                                required
                                                className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                            >
                                                <option value="">
                                                    Sélectionner
                                                </option>
                                                {categories.map((category) => (
                                                    <option
                                                        key={category.id}
                                                        value={category.id}
                                                    >
                                                        {category.name}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError
                                                message={errors.category_id}
                                            />
                                        </div>
                                        <div className="grid min-w-0 gap-1.5">
                                            <Label htmlFor="product-unit">
                                                Unité
                                            </Label>
                                            <select
                                                id="product-unit"
                                                name="product_unit_id"
                                                required
                                                className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                            >
                                                <option value="">
                                                    Sélectionner
                                                </option>
                                                {productUnits.map((unit) => (
                                                    <option
                                                        key={unit.id}
                                                        value={unit.id}
                                                    >
                                                        {unit.name}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError
                                                message={errors.product_unit_id}
                                            />
                                        </div>
                                        <div className="grid min-w-0 gap-1.5">
                                            <Label htmlFor="reference-price">
                                                Prix de référence
                                            </Label>
                                            <Input
                                                id="reference-price"
                                                name="reference_price"
                                                inputMode="decimal"
                                                placeholder="0.00"
                                                required
                                            />
                                            <InputError
                                                message={errors.reference_price}
                                            />
                                        </div>
                                        <div className="grid min-w-0 gap-1.5">
                                            <Label htmlFor="is-active">
                                                Disponibilité
                                            </Label>
                                            <select
                                                id="is-active"
                                                name="is_active"
                                                defaultValue="1"
                                                className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                            >
                                                <option value="1">Actif</option>
                                                <option value="0">
                                                    Inactif
                                                </option>
                                            </select>
                                            <InputError
                                                message={errors.is_active}
                                            />
                                        </div>
                                        <div className="grid min-w-0 gap-1.5">
                                            <Label htmlFor="suivi-stock">
                                                Suivi stock
                                            </Label>
                                            <select
                                                id="suivi-stock"
                                                name="suivi_stock"
                                                defaultValue="1"
                                                className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                            >
                                                <option value="1">Suivi</option>
                                                <option value="0">
                                                    Non suivi
                                                </option>
                                            </select>
                                            <InputError
                                                message={errors.suivi_stock}
                                            />
                                        </div>
                                        <div className="sm:col-span-2 xl:col-span-3">
                                            <Button
                                                type="submit"
                                                disabled={
                                                    processing ||
                                                    !canCreateProducts
                                                }
                                            >
                                                {processing && <Spinner />}
                                                Créer
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </section>

                        <section className="grid max-w-full min-w-0 gap-4 xl:grid-cols-2">
                            <ReferenceManager
                                title="Catégories"
                                items={adminCategories}
                                storeAction={storeCategory.form()}
                                archiveAction={(id) => archiveCategory.form(id)}
                                restoreAction={(id) => restoreCategory.form(id)}
                                errorKey="category"
                            />
                            <ReferenceManager
                                title="Unités produit"
                                items={adminProductUnits}
                                storeAction={storeProductUnit.form()}
                                archiveAction={(id) =>
                                    archiveProductUnit.form(id)
                                }
                                restoreAction={(id) =>
                                    restoreProductUnit.form(id)
                                }
                                errorKey="product_unit"
                            />
                        </section>
                    </>
                )}
            </div>
        </>
    );
}

function ReferenceManager({
    title,
    items,
    storeAction,
    archiveAction,
    restoreAction,
    errorKey,
}: {
    title: string;
    items: CatalogueReference[];
    storeAction: { action: string; method: 'post' };
    archiveAction: (id: number) => { action: string; method: 'post' };
    restoreAction: (id: number) => { action: string; method: 'post' };
    errorKey: string;
}) {
    return (
        <div className="min-w-0 rounded-lg border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <h2 className="text-base font-semibold">{title}</h2>

            <Form
                {...storeAction}
                resetOnSuccess
                className="mt-3 flex min-w-0 gap-2"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="min-w-0 flex-1">
                            <Label
                                className="sr-only"
                                htmlFor={`${title}-name`}
                            >
                                Nom
                            </Label>
                            <Input id={`${title}-name`} name="name" required />
                            <InputError
                                message={errors.name ?? errors[errorKey]}
                                className="mt-1"
                            />
                        </div>
                        <Button type="submit" disabled={processing}>
                            Ajouter
                        </Button>
                    </>
                )}
            </Form>

            <div className="mt-4 divide-y rounded-md border">
                {items.length === 0 ? (
                    <div className="px-3 py-6 text-sm text-muted-foreground">
                        Aucune entrée.
                    </div>
                ) : (
                    items.map((item) => (
                        <div
                            key={item.id}
                            className="flex min-w-0 items-center justify-between gap-2 px-3 py-2 text-sm"
                        >
                            <span
                                className={
                                    item.deleted_at
                                        ? 'min-w-0 truncate text-muted-foreground line-through'
                                        : 'min-w-0 truncate'
                                }
                            >
                                {item.name}
                            </span>
                            <Form
                                {...(item.deleted_at
                                    ? restoreAction(item.id)
                                    : archiveAction(item.id))}
                            >
                                {({ processing }) => (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        type="submit"
                                        disabled={processing}
                                    >
                                        {item.deleted_at ? (
                                            <>
                                                <RotateCcw />
                                                Restaurer
                                            </>
                                        ) : (
                                            'Archiver'
                                        )}
                                    </Button>
                                )}
                            </Form>
                        </div>
                    ))
                )}
            </div>
        </div>
    );
}

ProductsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Produits',
            href: productsIndex(),
        },
    ],
};
