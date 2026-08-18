import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { index as productsIndex } from '@/routes/products';

type Product = {
    id: number;
    name: string;
    reference_price: string;
};

type PriceHistory = {
    id: number;
    reference_price: string;
    effective_at: string;
    actor_name: string | null;
};

export default function ProductPriceHistory({
    product,
    histories,
}: {
    product: Product;
    histories: PriceHistory[];
}) {
    return (
        <>
            <Head title={`Historique prix - ${product.name}`} />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-xl font-semibold">Historique des prix</h1>
                        <p className="text-sm text-muted-foreground">
                            {product.name} · prix actuel {product.reference_price} MAD
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={productsIndex()}>Retour</Link>
                    </Button>
                </div>

                <div className="overflow-hidden rounded-lg border border-sidebar-border/70 dark:border-sidebar-border">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b bg-muted/40 text-muted-foreground">
                            <tr>
                                <th className="px-3 py-2 font-medium">Prix référence</th>
                                <th className="px-3 py-2 font-medium">Date effective</th>
                                <th className="px-3 py-2 font-medium">Acteur</th>
                            </tr>
                        </thead>
                        <tbody>
                            {histories.length === 0 ? (
                                <tr>
                                    <td colSpan={3} className="px-3 py-10 text-center text-muted-foreground">
                                        Aucun historique enregistré.
                                    </td>
                                </tr>
                            ) : (
                                histories.map((history) => (
                                    <tr key={history.id} className="border-b last:border-b-0">
                                        <td className="px-3 py-2">{history.reference_price} MAD</td>
                                        <td className="px-3 py-2">
                                            {new Date(history.effective_at).toLocaleString('fr-MA')}
                                        </td>
                                        <td className="px-3 py-2">{history.actor_name ?? '-'}</td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

ProductPriceHistory.layout = {
    breadcrumbs: [
        {
            title: 'Produits',
            href: productsIndex(),
        },
        {
            title: 'Historique prix',
            href: '#',
        },
    ],
};
