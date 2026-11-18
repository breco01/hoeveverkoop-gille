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
    unit_quantity: string;
    stock_unit: "package" | "kg";
    stock_unit_label: string;
    packages_per_crate: string | number | null;
    kg_per_crate: string | number | null;
    total_weight: string;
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
    statistics: {
        total_products: number;
        low_stock: number;
        out_of_stock: number;
    };
    filters: {
        search: string;
        status: string;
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

/** Display the stored quantity first, with a subtle crate breakdown below. */
function StockAmount({
    product,
    value,
    emphasis = false,
}: {
    product: StockProduct;
    value: string;
    emphasis?: boolean;
}) {
    const quantity = Number(value);
    const unitLabel = product.stock_unit === "package" ? "zakken" : "kg";
    const capacity = Number(
        product.stock_unit === "package"
            ? product.packages_per_crate
            : product.kg_per_crate,
    );

    let breakdown: string | null = null;

    if (
        Number.isFinite(quantity) &&
        quantity > 0 &&
        Number.isFinite(capacity) &&
        capacity > 0
    ) {
        // Integer thousandths avoid floating-point remainder artifacts.
        const quantityUnits = Math.round(quantity * 1000);
        const capacityUnits = Math.round(capacity * 1000);

        if (capacityUnits > 0) {
            const crates = Math.floor(quantityUnits / capacityUnits);
            const remainder = (quantityUnits % capacityUnits) / 1000;
            const remainderLabel =
                product.stock_unit === "package"
                    ? remainder === 1
                        ? "zak"
                        : "zakken"
                    : "kg";

            if (crates > 0) {
                breakdown = `${formatQuantity(crates)} ${crates === 1 ? "bak" : "bakken"}${remainder > 0 ? ` + ${formatQuantity(remainder)} ${remainderLabel}` : ""}`;
            }
        }
    }

    return (
        <div>
            <div className={emphasis ? "font-semibold" : "font-medium"}>
                {Number.isFinite(quantity) ? formatQuantity(quantity) : "—"}{" "}
                <span className="font-normal text-muted-foreground">
                    {unitLabel}
                </span>
            </div>
            {breakdown && (
                <div className="mt-1 whitespace-nowrap text-xs text-muted-foreground">
                    {breakdown}
                </div>
            )}
        </div>
    );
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

const stockStatusFilters = [
    { value: "all", label: "Alle producten" },
    { value: "active", label: "Actief" },
    { value: "inactive", label: "Inactief" },
    { value: "low_stock", label: "Lage voorraad" },
    { value: "out_of_stock", label: "Uitgeput" },
] as const;

export default function StockIndex({ products, statistics, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? "");

    const handleStatusChange = (status: string) => {
        router.get(
            "/admin/stock",
            {
                ...(filters.search ? { search: filters.search } : {}),
                ...(status !== "all" ? { status } : {}),
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    function handleSearch(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        router.get(
            "/admin/stock",
            {
                ...(search.trim() ? { search: search.trim() } : {}),
                ...(filters.status !== "all" ? { status: filters.status } : {}),
            },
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
            {
                ...(filters.status !== "all" ? { status: filters.status } : {}),
            },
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
                            {statistics.total_products}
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
                            {statistics.low_stock}
                        </p>

                        <p className="mt-1 text-xs text-muted-foreground">
                            Actieve producten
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
                            {statistics.out_of_stock}
                        </p>

                        <p className="mt-1 text-xs text-muted-foreground">
                            Actieve producten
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

                    {/* Voorraadfilters */}
                    <div className="flex justify-center gap-2 overflow-x-auto border-b px-5 py-3">
                        {stockStatusFilters.map((filter) => {
                            const isSelected = filters.status === filter.value;

                            return (
                                <button
                                    key={filter.value}
                                    type="button"
                                    onClick={() =>
                                        handleStatusChange(filter.value)
                                    }
                                    aria-pressed={isSelected}
                                    className={`shrink-0 rounded-md border px-3 py-1.5 text-sm font-medium transition-colors ${
                                        isSelected
                                            ? "border-primary bg-primary/10 text-primary"
                                            : "border-border bg-background text-muted-foreground hover:bg-muted hover:text-foreground"
                                    }`}
                                >
                                    {filter.label}
                                </button>
                            );
                        })}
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
                                    ? "Er zijn geen producten die overeenkomen met je zoekopdracht en de geselecteerde filter."
                                    : filters.status === "low_stock"
                                      ? "Er zijn momenteel geen actieve producten met lage voorraad."
                                      : filters.status === "out_of_stock"
                                        ? "Er zijn momenteel geen actieve producten zonder beschikbare voorraad."
                                        : filters.status === "active"
                                          ? "Er zijn momenteel geen actieve producten."
                                          : filters.status === "inactive"
                                            ? "Er zijn momenteel geen inactieve producten."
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
                            <table className="w-full min-w-[1050px] table-fixed text-left text-sm">
                                <colgroup>
                                    <col className="w-[24%]" />
                                    <col className="w-[14%]" />
                                    <col className="w-[13%]" />
                                    <col className="w-[13%]" />
                                    <col className="w-[11%]" />
                                    <col className="w-[15%]" />
                                    <col className="w-[10%]" />
                                </colgroup>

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
                                            Voorraadstatus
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
                                                <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                                                    <span className="font-medium">
                                                        {product.name}
                                                    </span>

                                                    {!product.is_active && (
                                                        <span className="inline-flex shrink-0 items-center rounded-md border border-border/70 bg-muted/50 px-2 py-0.5 text-[11px] font-medium leading-none text-muted-foreground">
                                                            Inactief
                                                        </span>
                                                    )}
                                                </div>

                                                {product.sku && (
                                                    <div className="mt-1 text-xs text-muted-foreground">
                                                        {product.sku}
                                                    </div>
                                                )}
                                            </td>

                                            <td className="px-5 py-4">
                                                <StockAmount
                                                    product={product}
                                                    value={product.quantity}
                                                />
                                            </td>

                                            <td className="px-5 py-4">
                                                <StockAmount
                                                    product={product}
                                                    value={
                                                        product.reserved_quantity
                                                    }
                                                />
                                            </td>

                                            <td className="px-5 py-4">
                                                <StockAmount
                                                    product={product}
                                                    value={
                                                        product.available_quantity
                                                    }
                                                    emphasis
                                                />
                                            </td>

                                            <td className="px-5 py-4">
                                                <StockAmount
                                                    product={product}
                                                    value={
                                                        product.minimum_quantity
                                                    }
                                                />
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
