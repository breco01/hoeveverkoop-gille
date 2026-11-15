import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, router } from "@inertiajs/react";
import { Minus, Plus, ShoppingCart } from "lucide-react";
import { useEffect, useMemo, useState } from "react";

type ProductCategory = {
    id: number;
    name: string;
};

type Product = {
    id: number;
    product_category_id: number;
    name: string;
    slug: string;
    sku: string | null;
    description: string | null;
    unit: string;
    unit_quantity: string | number;
    stock_unit: "package" | "kg";
    price: string | number;
    packages_per_crate: number | null;
    kg_per_crate: string | number | null;
    image_url: string | null;
    category: ProductCategory;
};

type Props = {
    products: Product[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Dashboard", href: "/customer" },
    { title: "Assortiment", href: "/customer/products" },
];

const priceFormatter = new Intl.NumberFormat("nl-BE", {
    style: "currency",
    currency: "EUR",
});

const quantityFormatter = new Intl.NumberFormat("nl-BE", {
    maximumFractionDigits: 3,
});

function ProductCard({ product }: { product: Product }) {
    const [quantity, setQuantity] = useState(1);
    const [processing, setProcessing] = useState(false);
    const [added, setAdded] = useState(false);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (!added) {
            return;
        }

        const timeout = window.setTimeout(() => {
            setAdded(false);
        }, 2000);

        return () => window.clearTimeout(timeout);
    }, [added]);

    const isPackage = product.stock_unit === "package";

    const crateQuantity = Number(
        isPackage ? product.packages_per_crate : product.kg_per_crate,
    );

    const unitPrice = Number(product.price);
    const cratePrice = unitPrice * crateQuantity;

    const crateContents = isPackage
        ? `${quantityFormatter.format(crateQuantity)} zakken van ${quantityFormatter.format(Number(product.unit_quantity))} ${product.unit}`
        : `${quantityFormatter.format(crateQuantity)} kg`;

    function addToCart() {
        if (processing || quantity < 1 || quantity > 999) {
            return;
        }

        setProcessing(true);
        setAdded(false);
        setError(null);

        router.post(
            "/customer/cart",
            {
                product_id: product.id,
                quantity,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setAdded(true);
                    setQuantity(1);
                },
                onError: (errors) => {
                    setError(
                        errors.quantity ??
                            errors.product_id ??
                            "Het product kon niet worden toegevoegd.",
                    );
                },
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <article className="relative flex flex-col overflow-hidden rounded-xl border bg-card transition-shadow hover:shadow-md">
            <div className="flex aspect-[4/3] items-center justify-center overflow-hidden bg-muted">
                {product.image_url ? (
                    <img
                        src={product.image_url}
                        alt={product.name}
                        loading="lazy"
                        className="h-full w-full object-cover"
                    />
                ) : (
                    <div className="flex flex-col items-center gap-2 text-muted-foreground">
                        <span className="text-3xl">🥔</span>
                        <span className="text-xs">Geen afbeelding</span>
                    </div>
                )}
            </div>

            <div className="flex flex-1 flex-col p-4">
                <h3 className="font-semibold">{product.name}</h3>

                {product.description && (
                    <p className="mt-2 line-clamp-3 text-sm text-muted-foreground">
                        {product.description}
                    </p>
                )}

                <div className="mt-auto pt-5">
                    <div className="flex items-baseline gap-1">
                        <span className="text-2xl font-bold tracking-tight tabular-nums">
                            {priceFormatter.format(cratePrice)}
                        </span>

                        <span className="text-sm text-muted-foreground">
                            /bak
                        </span>
                    </div>

                    <p className="mt-1 text-sm text-muted-foreground">
                        {crateContents} per bak
                    </p>

                    <p className="mt-2 text-xs text-muted-foreground">
                        {priceFormatter.format(unitPrice)} per{" "}
                        {isPackage ? "zak" : "kg"}
                    </p>

                    <div className="mt-5 flex items-center justify-between gap-3">
                        <span className="text-sm font-medium">
                            Aantal bakken
                        </span>

                        <div className="flex items-center rounded-lg border">
                            <button
                                type="button"
                                onClick={() => {
                                    setQuantity((value) =>
                                        Math.max(1, value - 1),
                                    );
                                    setAdded(false);
                                }}
                                disabled={processing || quantity <= 1}
                                aria-label={`Minder bakken ${product.name}`}
                                className="rounded-l-lg p-2 hover:bg-muted disabled:opacity-40"
                            >
                                <Minus size={16} />
                            </button>

                            <span className="min-w-10 px-1 text-center text-sm font-medium tabular-nums">
                                {quantity}
                            </span>

                            <button
                                type="button"
                                onClick={() => {
                                    setQuantity((value) =>
                                        Math.min(999, value + 1),
                                    );
                                    setAdded(false);
                                }}
                                disabled={processing || quantity >= 999}
                                aria-label={`Meer bakken ${product.name}`}
                                className="rounded-r-lg p-2 hover:bg-muted disabled:opacity-40"
                            >
                                <Plus size={16} />
                            </button>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={addToCart}
                        disabled={processing}
                        className="mt-3 flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground transition-opacity hover:opacity-90 disabled:opacity-50"
                    >
                        <ShoppingCart size={17} />
                        {processing
                            ? "Toevoegen..."
                            : "Toevoegen aan winkelmandje"}
                    </button>

                    {added && (
                        <div
                            role="status"
                            className="pointer-events-none absolute inset-x-3 top-3 z-10 flex justify-center"
                        >
                            <div className="flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2.5 text-sm font-medium text-white shadow-lg">
                                <span aria-hidden="true">✓</span>
                                Toegevoegd aan winkelmandje
                            </div>
                        </div>
                    )}

                    {error && (
                        <p
                            role="alert"
                            className="mt-2 text-center text-xs text-destructive"
                        >
                            {error}
                        </p>
                    )}
                </div>
            </div>
        </article>
    );
}

export default function Index({ products }: Props) {
    const groupedProducts = useMemo(() => {
        const groups = new Map<
            number,
            { category: ProductCategory; products: Product[] }
        >();

        for (const product of products) {
            const category = product.category;

            if (!groups.has(category.id)) {
                groups.set(category.id, {
                    category,
                    products: [],
                });
            }

            groups.get(category.id)!.products.push(product);
        }

        return Array.from(groups.values());
    }, [products]);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Ons assortiment" />

            <div className="flex flex-1 flex-col gap-8 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Ons assortiment
                        </h1>

                        <p className="mt-1 text-sm text-muted-foreground">
                            Bestel onze producten per volledige bak.
                        </p>
                    </div>

                    <Link
                        href="/customer/cart"
                        className="inline-flex items-center gap-2 rounded-lg border bg-card px-4 py-2.5 text-sm font-medium hover:bg-muted"
                    >
                        <ShoppingCart size={18} />
                        Winkelmandje bekijken
                    </Link>
                </div>

                {products.length === 0 ? (
                    <div className="rounded-xl border bg-card p-10 text-center">
                        <h2 className="font-semibold">
                            Geen producten beschikbaar
                        </h2>

                        <p className="mt-2 text-sm text-muted-foreground">
                            Er zijn momenteel geen producten beschikbaar om te
                            bestellen.
                        </p>
                    </div>
                ) : (
                    groupedProducts.map(({ category, products }) => (
                        <section key={category.id} className="space-y-4">
                            <div className="border-b pb-3">
                                <h2 className="text-lg font-semibold">
                                    {category.name}
                                </h2>

                                <p className="text-sm text-muted-foreground">
                                    {products.length}{" "}
                                    {products.length === 1
                                        ? "product"
                                        : "producten"}
                                </p>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                                {products.map((product) => (
                                    <ProductCard
                                        key={product.id}
                                        product={product}
                                    />
                                ))}
                            </div>
                        </section>
                    ))
                )}
            </div>
        </AppLayout>
    );
}
