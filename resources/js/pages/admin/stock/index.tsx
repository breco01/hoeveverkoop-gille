import { Head, Link, router } from "@inertiajs/react";
import {
    AlertTriangle,
    ArrowRight,
    Boxes,
    CheckCircle2,
    Package,
    Search,
    XCircle,
} from "lucide-react";
import { useState, type FormEvent } from "react";

import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";

interface StockProduct {
    id: number;
    name: string;
    sku: string | null;
    unit: string;
    category: string | null;
    is_active: boolean;
    quantity: string;
    reserved_quantity: string;
    available_quantity: string;
    minimum_quantity: string;
    is_low_stock: boolean;
    is_out_of_stock: boolean;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedProducts {
    data: StockProduct[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}

interface Props {
    products: PaginatedProducts;
    filters: {
        search: string;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: "Beheer",
        href: "/admin",
    },
    {
        title: "Voorraadbeheer",
        href: "/admin/stock",
    },
];

function formatQuantity(value: string | number): string {
    return new Intl.NumberFormat("nl-BE", {
        minimumFractionDigits: 0,
        maximumFractionDigits: 3,
    }).format(Number(value));
}

function StockStatus({ product }: { product: StockProduct }) {
    if (product.is_out_of_stock) {
        return (
            <span className="inline-flex items-center gap-1.5 text-xs font-medium text-red-500">
                <XCircle className="size-3.5" />
                Uitgeput
            </span>
        );
    }

    if (product.is_low_stock) {
        return (
            <span className="inline-flex items-center gap-1.5 text-xs font-medium text-amber-500">
                <AlertTriangle className="size-3.5" />
                Lage voorraad
            </span>
        );
    }

    return (
        <span className="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-500">
            <CheckCircle2 className="size-3.5" />
            Voldoende
        </span>
    );
}

export default function StockIndex({ products, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? "");

    const lowStockCount = products.data.filter(
        (product) => product.is_low_stock && !product.is_out_of_stock,
    ).length;

    const outOfStockCount = products.data.filter(
        (product) => product.is_out_of_stock,
    ).length;

    function handleSearch(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        router.get(
            "/admin/stock",
            { search },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function clearSearch() {
        setSearch("");

        router.get(
            "/admin/stock",
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Voorraadbeheer" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                {/* Header */}
                <div className="flex flex-col gap-2">
                    <div className="flex items-center gap-3">
                        <div className="flex size-11 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <Boxes className="size-6" />
                        </div>

                        <div>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                Voorraadbeheer
                            </h1>

                            <p className="text-sm text-muted-foreground">
                                Beheer de beschikbare voorraad van alle
                                producten.
                            </p>
                        </div>
                    </div>
                </div>

                {/* Summary cards */}
                <div className="grid gap-4 sm:grid-cols-3">
                    <div className="rounded-xl border bg-card p-5">
                        <div className="flex items-center justify-between">
                            <span className="text-sm text-muted-foreground">
                                Producten
                            </span>

                            <Package className="size-5 text-muted-foreground" />
                        </div>

                        <p className="mt-3 text-3xl font-semibold">
                            {products.total}
                        </p>

                        <p className="mt-1 text-xs text-muted-foreground">
                            Totaal aantal producten
                        </p>
                    </div>

                    <div className="rounded-xl border bg-card p-5">
                        <div className="flex items-center justify-between">
                            <span className="text-sm text-muted-foreground">
                                Lage voorraad
                            </span>

                            <AlertTriangle className="size-5 text-amber-500" />
                        </div>

                        <p className="mt-3 text-3xl font-semibold">
                            {lowStockCount}
                        </p>

                        <p className="mt-1 text-xs text-muted-foreground">
                            Op deze pagina
                        </p>
                    </div>

                    <div className="rounded-xl border bg-card p-5">
                        <div className="flex items-center justify-between">
                            <span className="text-sm text-muted-foreground">
                                Uitgeput
                            </span>

                            <XCircle className="size-5 text-red-500" />
                        </div>

                        <p className="mt-3 text-3xl font-semibold">
                            {outOfStockCount}
                        </p>

                        <p className="mt-1 text-xs text-muted-foreground">
                            Op deze pagina
                        </p>
                    </div>
                </div>

                {/* Products table */}
                <div className="overflow-hidden rounded-xl border bg-card">
                    <div className="flex flex-col gap-4 border-b p-5 md:flex-row md:items-center md:justify-between">
                        <div>
                            <h2 className="text-lg font-semibold">
                                Voorraadoverzicht
                            </h2>

                            <p className="text-sm text-muted-foreground">
                                Raadpleeg de voorraad per product.
                            </p>
                        </div>

                        <form
                            onSubmit={handleSearch}
                            className="flex w-full gap-2 md:w-auto"
                        >
                            <div className="relative flex-1 md:w-72">
                                <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />

                                <input
                                    type="search"
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Zoek product of SKU..."
                                    className="h-10 w-full rounded-lg border bg-background pr-3 pl-9 text-sm outline-none focus:ring-2 focus:ring-ring"
                                />
                            </div>

                            <button
                                type="submit"
                                className="inline-flex h-10 items-center justify-center rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                            >
                                Zoeken
                            </button>
                        </form>
                    </div>

                    {filters.search && (
                        <div className="flex items-center gap-3 border-b bg-muted/30 px-5 py-3 text-sm">
                            <span className="text-muted-foreground">
                                Zoekresultaten voor:
                            </span>

                            <span className="font-medium">
                                {filters.search}
                            </span>

                            <button
                                type="button"
                                onClick={clearSearch}
                                className="ml-auto text-sm font-medium text-primary hover:underline"
                            >
                                Wissen
                            </button>
                        </div>
                    )}

                    {products.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                            <div className="mb-4 flex size-14 items-center justify-center rounded-full bg-muted">
                                <Package className="size-7 text-muted-foreground" />
                            </div>

                            <h3 className="text-lg font-semibold">
                                Geen producten gevonden
                            </h3>

                            <p className="mt-2 max-w-md text-sm text-muted-foreground">
                                {filters.search
                                    ? "Er zijn geen producten die overeenkomen met je zoekopdracht."
                                    : "Er zijn momenteel nog geen producten geregistreerd."}
                            </p>

                            {filters.search && (
                                <button
                                    type="button"
                                    onClick={clearSearch}
                                    className="mt-4 text-sm font-medium text-primary hover:underline"
                                >
                                    Alle producten bekijken
                                </button>
                            )}
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b bg-muted/40">
                                    <tr>
                                        <th className="px-5 py-3 font-medium">
                                            Product
                                        </th>

                                        <th className="px-5 py-3 font-medium">
                                            Fysieke voorraad
                                        </th>

                                        <th className="px-5 py-3 font-medium">
                                            Gereserveerd
                                        </th>

                                        <th className="px-5 py-3 font-medium">
                                            Beschikbaar
                                        </th>

                                        <th className="px-5 py-3 font-medium">
                                            Minimum
                                        </th>

                                        <th className="px-5 py-3 font-medium">
                                            Status
                                        </th>

                                        <th className="px-5 py-3 text-right font-medium">
                                            Actie
                                        </th>
                                    </tr>
                                </thead>

                                <tbody className="divide-y">
                                    {products.data.map((product) => (
                                        <tr
                                            key={product.id}
                                            className="transition-colors hover:bg-muted/30"
                                        >
                                            <td className="px-5 py-4">
                                                <div className="font-medium">
                                                    {product.name}
                                                </div>

                                                <div className="mt-1 text-xs text-muted-foreground">
                                                    {product.category ??
                                                        "Geen categorie"}

                                                    {product.sku && (
                                                        <>
                                                            {" · "}
                                                            {product.sku}
                                                        </>
                                                    )}
                                                </div>

                                                {!product.is_active && (
                                                    <span className="mt-1 inline-block text-xs text-muted-foreground">
                                                        Inactief
                                                    </span>
                                                )}
                                            </td>

                                            <td className="px-5 py-4">
                                                <span className="font-medium">
                                                    {formatQuantity(
                                                        product.quantity,
                                                    )}
                                                </span>

                                                <span className="ml-1 text-muted-foreground">
                                                    {product.unit}
                                                </span>
                                            </td>

                                            <td className="px-5 py-4">
                                                {formatQuantity(
                                                    product.reserved_quantity,
                                                )}

                                                <span className="ml-1 text-muted-foreground">
                                                    {product.unit}
                                                </span>
                                            </td>

                                            <td className="px-5 py-4">
                                                <span className="font-semibold">
                                                    {formatQuantity(
                                                        product.available_quantity,
                                                    )}
                                                </span>

                                                <span className="ml-1 text-muted-foreground">
                                                    {product.unit}
                                                </span>
                                            </td>

                                            <td className="px-5 py-4">
                                                {formatQuantity(
                                                    product.minimum_quantity,
                                                )}

                                                <span className="ml-1 text-muted-foreground">
                                                    {product.unit}
                                                </span>
                                            </td>

                                            <td className="px-5 py-4">
                                                <StockStatus
                                                    product={product}
                                                />
                                            </td>

                                            <td className="px-5 py-4 text-right">
                                                <Link
                                                    href={`/admin/stock/${product.id}`}
                                                    className="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline"
                                                >
                                                    Beheren
                                                    <ArrowRight className="size-4" />
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {/* Pagination */}
                    {products.last_page > 1 && (
                        <div className="flex flex-col gap-3 border-t px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-sm text-muted-foreground">
                                {products.from}–{products.to} van{" "}
                                {products.total} producten
                            </p>

                            <div className="flex flex-wrap gap-1">
                                {products.links.map((link, index) => (
                                    <span key={index}>
                                        {link.url ? (
                                            <Link
                                                href={link.url}
                                                preserveScroll
                                                className={`inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border px-2 text-sm transition-colors ${
                                                    link.active
                                                        ? "border-primary bg-primary text-primary-foreground"
                                                        : "hover:bg-muted"
                                                }`}
                                            >
                                                <span
                                                    dangerouslySetInnerHTML={{
                                                        __html: link.label,
                                                    }}
                                                />
                                            </Link>
                                        ) : (
                                            <span
                                                className="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border px-2 text-sm text-muted-foreground opacity-50"
                                                dangerouslySetInnerHTML={{
                                                    __html: link.label,
                                                }}
                                            />
                                        )}
                                    </span>
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
