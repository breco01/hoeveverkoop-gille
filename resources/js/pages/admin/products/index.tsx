import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, router } from "@inertiajs/react";
import { useEffect, useState } from "react";
import type { FormEvent } from "react";

type ProductCategory = {
    id: number;
    name: string;
    is_active: boolean;
};

type Product = {
    id: number;
    name: string;
    slug: string;
    sku: string | null;
    description: string | null;
    unit: string;
    unit_quantity: string;
    stock_unit: "package" | "kg";
    packages_per_crate: number | null;
    kg_per_crate: string | number | null;
    price: string;
    sort_order: number;
    is_active: boolean;
    image_url: string | null;
    category: {
        id: number;
        name: string;
    };
};

type PaginatedProducts = {
    data: Product[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    from: number | null;
    to: number | null;
};

type Props = {
    products: PaginatedProducts;
    categories: ProductCategory[];
    filters: {
        search: string;
        category: string | null;
    };
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: "Productbeheer",
        href: "/admin/products",
    },
];

const priceFormatter = new Intl.NumberFormat("nl-BE", {
    style: "currency",
    currency: "EUR",
});

const quantityFormatter = new Intl.NumberFormat("nl-BE", {
    maximumFractionDigits: 3,
});

export default function Index({ products, categories, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? "");
    const [category, setCategory] = useState(
        filters.category ? String(filters.category) : "",
    );

    useEffect(() => {
        setSearch(filters.search ?? "");
        setCategory(filters.category ? String(filters.category) : "");
    }, [filters.search, filters.category]);

    const applyFilters = (searchValue: string, categoryValue: string) => {
        const params: Record<string, string> = {};

        const trimmedSearch = searchValue.trim();

        if (trimmedSearch !== "") {
            params.search = trimmedSearch;
        }

        if (categoryValue !== "") {
            params.category = categoryValue;
        }

        router.get("/admin/products", params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const handleSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        applyFilters(search, category);
    };

    const handleCategoryChange = (value: string) => {
        setCategory(value);
        applyFilters(search, value);
    };

    const clearFilters = () => {
        setSearch("");
        setCategory("");

        applyFilters("", "");
    };

    const hasActiveFilters =
        Boolean(filters.search) || Boolean(filters.category);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Productbeheer" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {/* Paginatitel */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Productbeheer
                        </h1>

                        <p className="mt-1 text-sm text-muted-foreground">
                            Beheer het assortiment van Hoeveverkoop Gille.
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link
                            href="/admin/product-categories"
                            className="inline-flex items-center justify-center rounded-md border px-4 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                        >
                            Categorieën beheren
                        </Link>

                        <Link
                            href="/admin/products/create"
                            className="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                        >
                            + Nieuw product
                        </Link>
                    </div>
                </div>

                {/* Productoverzicht */}
                <div className="overflow-hidden rounded-xl border bg-card">
                    {/* Titel en filters */}
                    <div className="flex flex-col gap-4 border-b p-4 xl:flex-row xl:items-center xl:justify-between">
                        <div className="shrink-0">
                            <h2 className="font-semibold">
                                Producten ({products.total})
                            </h2>

                            {hasActiveFilters && (
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Gefilterd productoverzicht
                                </p>
                            )}
                        </div>

                        <form
                            onSubmit={handleSearch}
                            role="search"
                            className="flex w-full flex-col gap-2 sm:flex-row sm:items-center xl:w-auto"
                        >
                            <input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Productnaam, SKU of beschrijving..."
                                aria-label="Producten zoeken"
                                className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none transition-colors placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring sm:min-w-64 xl:w-80"
                            />

                            <select
                                value={category}
                                onChange={(event) =>
                                    handleCategoryChange(event.target.value)
                                }
                                aria-label="Filter op categorie"
                                className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring sm:w-52"
                            >
                                <option value="">Alle categorieën</option>

                                {categories.map((item) => (
                                    <option
                                        key={item.id}
                                        value={String(item.id)}
                                    >
                                        {item.name}
                                        {!item.is_active ? " (inactief)" : ""}
                                    </option>
                                ))}
                            </select>

                            <button
                                type="submit"
                                className="inline-flex h-10 shrink-0 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                            >
                                Zoeken
                            </button>

                            {hasActiveFilters && (
                                <button
                                    type="button"
                                    onClick={clearFilters}
                                    className="inline-flex h-10 shrink-0 items-center justify-center rounded-md border px-4 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                                >
                                    Wissen
                                </button>
                            )}
                        </form>
                    </div>

                    {/* Producttabel */}
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[1050px] text-left text-sm">
                            <thead className="border-b bg-muted/50">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Product
                                    </th>

                                    <th className="px-4 py-3 font-medium">
                                        SKU
                                    </th>

                                    <th className="px-4 py-3 font-medium">
                                        Categorie
                                    </th>

                                    <th className="px-4 py-3 font-medium">
                                        Eenheid
                                    </th>

                                    <th className="px-4 py-3 text-right font-medium">
                                        Verkoopprijs
                                    </th>

                                    <th className="px-4 py-3 text-center font-medium">
                                        Volgorde
                                    </th>

                                    <th className="px-4 py-3 font-medium">
                                        Status
                                    </th>

                                    <th className="px-4 py-3 text-right font-medium">
                                        Acties
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                {products.data.map((product) => (
                                    <tr
                                        key={product.id}
                                        className="border-b transition-colors last:border-0 hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-3">
                                                {product.image_url ? (
                                                    <img
                                                        src={product.image_url}
                                                        alt={`Afbeelding van ${product.name}`}
                                                        className="h-14 w-14 shrink-0 rounded-md border bg-muted object-cover"
                                                        loading="lazy"
                                                    />
                                                ) : (
                                                    <div
                                                        className="flex h-14 w-14 shrink-0 items-center justify-center rounded-md border bg-muted text-xs text-muted-foreground"
                                                        aria-label="Geen productafbeelding"
                                                        title="Geen productafbeelding"
                                                    >
                                                        Geen foto
                                                    </div>
                                                )}

                                                <div className="min-w-0">
                                                    <div className="font-medium">
                                                        {product.name}
                                                    </div>

                                                    {product.description && (
                                                        <p
                                                            className="mt-1 max-w-xs truncate text-xs text-muted-foreground"
                                                            title={
                                                                product.description
                                                            }
                                                        >
                                                            {
                                                                product.description
                                                            }
                                                        </p>
                                                    )}
                                                </div>
                                            </div>
                                        </td>

                                        <td className="px-4 py-3 text-muted-foreground">
                                            {product.sku ?? "—"}
                                        </td>

                                        <td className="px-4 py-3">
                                            {product.category?.name ?? "—"}
                                        </td>

                                        <td className="px-4 py-3">
                                            {quantityFormatter.format(
                                                Number(product.unit_quantity),
                                            )}{" "}
                                            {product.unit}
                                        </td>

                                        <td className="px-4 py-3 text-right">
                                            {(() => {
                                                const isPackage =
                                                    product.stock_unit ===
                                                    "package";

                                                const crateQuantity = isPackage
                                                    ? product.packages_per_crate
                                                    : product.kg_per_crate;

                                                const quantity =
                                                    Number(crateQuantity);

                                                const hasCrateQuantity =
                                                    crateQuantity !== null &&
                                                    crateQuantity !==
                                                        undefined &&
                                                    Number.isFinite(quantity) &&
                                                    quantity > 0;

                                                const cratePrice =
                                                    Number(product.price) *
                                                    quantity;

                                                return (
                                                    <div className="flex flex-col items-end gap-1 whitespace-nowrap">
                                                        <span className="text-base font-semibold tabular-nums">
                                                            {priceFormatter.format(
                                                                Number(
                                                                    product.price,
                                                                ),
                                                            )}
                                                            <span className="text-sm font-normal text-muted-foreground">
                                                                {isPackage
                                                                    ? "/zak"
                                                                    : "/kg"}
                                                            </span>
                                                        </span>

                                                        <span className="text-xs text-muted-foreground">
                                                            {hasCrateQuantity
                                                                ? `${priceFormatter.format(cratePrice)} per bak · ${quantityFormatter.format(quantity)} ${isPackage ? "zakken" : "kg"}`
                                                                : "Bakinhoud niet ingesteld"}
                                                        </span>
                                                    </div>
                                                );
                                            })()}
                                        </td>

                                        <td className="px-4 py-3 text-center">
                                            {product.sort_order}
                                        </td>

                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    product.is_active
                                                        ? "text-green-600 dark:text-green-400"
                                                        : "text-muted-foreground"
                                                }
                                            >
                                                {product.is_active
                                                    ? "Actief"
                                                    : "Inactief"}
                                            </span>
                                        </td>

                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={`/admin/products/${product.id}/edit`}
                                                className="inline-flex items-center justify-center rounded-md border px-3 py-1.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                                            >
                                                Bewerken
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>

                        {/* Geen producten gevonden */}
                        {products.data.length === 0 && (
                            <div className="p-10 text-center">
                                <p className="text-sm font-medium">
                                    {hasActiveFilters
                                        ? "Geen producten gevonden"
                                        : "Nog geen producten"}
                                </p>

                                <p className="mt-1 text-sm text-muted-foreground">
                                    {hasActiveFilters
                                        ? "Probeer andere zoekcriteria of wis de filters."
                                        : "Voeg je eerste product toe om van start te gaan."}
                                </p>

                                {hasActiveFilters ? (
                                    <button
                                        type="button"
                                        onClick={clearFilters}
                                        className="mt-4 text-sm font-medium underline underline-offset-4 hover:text-primary"
                                    >
                                        Alle producten tonen
                                    </button>
                                ) : (
                                    <Link
                                        href="/admin/products/create"
                                        className="mt-4 inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                                    >
                                        + Eerste product toevoegen
                                    </Link>
                                )}
                            </div>
                        )}
                    </div>
                </div>

                {/* Paginering */}
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-sm text-muted-foreground">
                        {products.total === 0
                            ? "Geen producten gevonden"
                            : `${products.from}–${products.to} van ${products.total} producten`}
                    </p>

                    {products.last_page > 1 && (
                        <div className="flex items-center gap-3">
                            {products.prev_page_url ? (
                                <Link
                                    href={products.prev_page_url}
                                    preserveScroll
                                    className="rounded-md border px-3 py-2 text-sm font-medium transition-colors hover:bg-accent"
                                >
                                    Vorige
                                </Link>
                            ) : (
                                <span className="rounded-md border px-3 py-2 text-sm text-muted-foreground opacity-50">
                                    Vorige
                                </span>
                            )}

                            <span className="text-sm text-muted-foreground">
                                Pagina {products.current_page} van{" "}
                                {products.last_page}
                            </span>

                            {products.next_page_url ? (
                                <Link
                                    href={products.next_page_url}
                                    preserveScroll
                                    className="rounded-md border px-3 py-2 text-sm font-medium transition-colors hover:bg-accent"
                                >
                                    Volgende
                                </Link>
                            ) : (
                                <span className="rounded-md border px-3 py-2 text-sm text-muted-foreground opacity-50">
                                    Volgende
                                </span>
                            )}
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
