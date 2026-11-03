import { Head, Link, router, useForm } from "@inertiajs/react";
import {
    AlertTriangle,
    ArrowDownRight,
    ArrowLeft,
    ArrowUpRight,
    CheckCircle2,
    Clock3,
    History,
    Minus,
    Package,
    Pencil,
    Plus,
    Save,
    Settings2,
    XCircle,
} from "lucide-react";
import { useState, type FormEvent } from "react";

import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";

type StockAction = "addition" | "removal" | "correction";

interface Stock {
    quantity: string;
    reserved_quantity: string;
    available_quantity: string;
    minimum_quantity: string;
    total_weight: string;
}

interface Product {
    id: number;
    name: string;
    sku: string | null;
    unit: string;
    unit_quantity: string;
    stock_unit: "package" | "kg";
    stock_unit_label: string;
    category: string | null;
    image_url: string | null;
    is_active: boolean;
    stock: Stock;
}

interface StockMovement {
    id: number;
    type: string;
    quantity_change: string;
    reserved_quantity_change: string;
    quantity_before: string;
    quantity_after: string;
    reserved_quantity_before: string;
    reserved_quantity_after: string;
    reason: string | null;
    created_at: string;
    user: {
        id: number;
        name: string;
    } | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedMovements {
    data: StockMovement[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}

interface Props {
    product: Product;
    movements: PaginatedMovements;
}

const actionOptions: {
    value: StockAction;
    label: string;
    description: string;
}[] = [
    {
        value: "addition",
        label: "Toevoegen",
        description: "Nieuwe voorraad registreren.",
    },
    {
        value: "removal",
        label: "Verminderen",
        description: "Voorraad uit de stock halen.",
    },
    {
        value: "correction",
        label: "Corrigeren",
        description: "De exacte fysieke voorraad instellen.",
    },
];

function normalizeQuantity(value: string): string {
    return value.trim().replace(",", ".");
}

function formatQuantity(value: string | number): string {
    return new Intl.NumberFormat("nl-BE", {
        minimumFractionDigits: 0,
        maximumFractionDigits: 3,
    }).format(Number(value));
}

function formatDate(value: string): string {
    return new Intl.DateTimeFormat("nl-BE", {
        dateStyle: "medium",
        timeStyle: "short",
    }).format(new Date(value));
}

function formatSignedQuantity(value: string | number): string {
    const number = Number(value);

    if (number > 0) {
        return `+${formatQuantity(number)}`;
    }

    return formatQuantity(number);
}

function getMovementLabel(type: string): string {
    const labels: Record<string, string> = {
        addition: "Toevoeging",
        removal: "Vermindering",
        correction: "Correctie",
        reservation: "Reservering",
        release: "Vrijgave",
        fulfillment: "Levering",
    };

    return labels[type] ?? type;
}

function getStockStatus(product: Product) {
    const available = Number(product.stock.available_quantity);
    const minimum = Number(product.stock.minimum_quantity);

    if (available <= 0) {
        return {
            label: "Uitgeput",
            icon: XCircle,
            className: "text-red-500",
        };
    }

    if (available <= minimum) {
        return {
            label: "Lage voorraad",
            icon: AlertTriangle,
            className: "text-amber-500",
        };
    }

    return {
        label: "Voldoende voorraad",
        icon: CheckCircle2,
        className: "text-emerald-500",
    };
}

export default function StockShow({ product, movements }: Props) {
    const [action, setAction] = useState<StockAction>("addition");

    const stockForm = useForm({
        type: "addition" as StockAction,
        quantity: "",
        reason: "",
    });

    const minimumForm = useForm({
        minimum_quantity: String(Number(product.stock.minimum_quantity)),
    });

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: "Beheer",
            href: "/admin",
        },
        {
            title: "Voorraadbeheer",
            href: "/admin/stock",
        },
        {
            title: product.name,
            href: `/admin/stock/${product.id}`,
        },
    ];

    const status = getStockStatus(product);
    const StatusIcon = status.icon;

    function handleActionChange(value: StockAction) {
        setAction(value);
        stockForm.setData("type", value);
        stockForm.clearErrors();
    }

    function handleStockSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        router.patch(
            `/admin/stock/${product.id}`,
            {
                type: stockForm.data.type,
                quantity: normalizeQuantity(stockForm.data.quantity),
                reason: stockForm.data.reason,
            },
            {
                preserveScroll: true,
                onStart: () => stockForm.clearErrors(),
                onError: (errors) => {
                    stockForm.setError(errors);
                },
                onSuccess: () => {
                    stockForm.reset("quantity", "reason");
                },
            },
        );
    }

    function handleMinimumSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        router.patch(
            `/admin/stock/${product.id}/minimum`,
            {
                minimum_quantity: normalizeQuantity(
                    minimumForm.data.minimum_quantity,
                ),
            },
            {
                preserveScroll: true,
                onStart: () => minimumForm.clearErrors(),
                onError: (errors) => {
                    minimumForm.setError(errors);
                },
            },
        );
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Voorraad - ${product.name}`} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                {/* Navigation */}
                <div>
                    <Link
                        href="/admin/stock"
                        className="inline-flex items-center gap-2 text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Terug naar voorraadbeheer
                    </Link>
                </div>

                {/* Product header */}
                <div className="flex flex-col gap-6 rounded-xl border bg-card p-5 sm:flex-row sm:items-center sm:gap-8">
                    <div
                        className="flex shrink-0 items-center justify-center overflow-hidden rounded-xl border bg-muted"
                        style={{
                            width: "96px",
                            height: "96px",
                            minWidth: "96px",
                            minHeight: "96px",
                            maxWidth: "96px",
                            maxHeight: "96px",
                        }}
                    >
                        {product.image_url ? (
                            <img
                                src={product.image_url}
                                alt={product.name}
                                className="object-contain"
                                style={{
                                    display: "block",
                                    width: "100%",
                                    height: "100%",
                                    maxWidth: "100%",
                                    maxHeight: "100%",
                                    objectFit: "contain",
                                }}
                            />
                        ) : (
                            <Package className="size-10 text-muted-foreground" />
                        )}
                    </div>

                    <div className="flex-1">
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {product.name}
                            </h1>

                            {!product.is_active && (
                                <span className="rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground">
                                    Inactief
                                </span>
                            )}
                        </div>

                        {product.sku && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                SKU: {product.sku}
                            </p>
                        )}

                        <div
                            className={`mt-3 inline-flex items-center gap-2 text-xs font-medium ${status.className}`}
                        >
                            <StatusIcon className="size-4" />
                            {status.label}
                        </div>
                    </div>
                </div>

                {/* Stock summary */}
                <div className="grid gap-4 md:grid-cols-3">
                    <div className="rounded-xl border bg-card p-5">
                        <div className="flex items-center justify-between">
                            <span className="text-sm text-muted-foreground">
                                Fysieke voorraad
                            </span>

                            <Package className="size-5 text-muted-foreground" />
                        </div>

                        <p className="mt-3 text-3xl font-semibold">
                            {formatQuantity(product.stock.quantity)}

                            <span className="ml-2 text-base font-normal text-muted-foreground">
                                {product.stock_unit_label}
                            </span>
                        </p>

                        <p className="mt-2 text-xs text-muted-foreground">
                            {product.stock_unit === "package"
                                ? `${formatQuantity(product.stock.total_weight)} kg totaalgewicht`
                                : "Totale hoeveelheid in voorraad"}
                        </p>
                    </div>

                    <div className="rounded-xl border bg-card p-5">
                        <div className="flex items-center justify-between">
                            <span className="text-sm text-muted-foreground">
                                Gereserveerd
                            </span>

                            <Clock3 className="size-5 text-amber-500" />
                        </div>

                        <p className="mt-3 text-3xl font-semibold">
                            {formatQuantity(product.stock.reserved_quantity)}

                            <span className="ml-2 text-base font-normal text-muted-foreground">
                                {product.stock_unit_label}
                            </span>
                        </p>

                        <p className="mt-2 text-xs text-muted-foreground">
                            Voor bestellingen gereserveerd
                        </p>
                    </div>

                    <div className="rounded-xl border bg-card p-5">
                        <div className="flex items-center justify-between">
                            <span className="text-sm text-muted-foreground">
                                Beschikbaar
                            </span>

                            <CheckCircle2 className="size-5 text-emerald-500" />
                        </div>

                        <p className="mt-3 text-3xl font-semibold">
                            {formatQuantity(product.stock.available_quantity)}

                            <span className="ml-2 text-base font-normal text-muted-foreground">
                                {product.stock_unit_label}
                            </span>
                        </p>

                        <p className="mt-2 text-xs text-muted-foreground">
                            Beschikbaar voor nieuwe bestellingen
                        </p>
                    </div>
                </div>

                {/* Forms */}
                <div className="grid grid-cols-1 items-stretch gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                    {/* Stock adjustment */}
                    <div className="flex h-full min-w-0 flex-col rounded-xl border bg-card">
                        <div className="border-b p-5">
                            <div className="flex items-center gap-2">
                                <Settings2 className="size-5 text-muted-foreground" />

                                <h2 className="text-lg font-semibold">
                                    Voorraad aanpassen
                                </h2>
                            </div>

                            <p className="mt-1 text-sm text-muted-foreground">
                                Registreer een voorraadwijziging. Elke
                                aanpassing wordt bijgehouden in de historiek.
                            </p>
                        </div>

                        <form
                            onSubmit={handleStockSubmit}
                            className="space-y-5 p-5"
                        >
                            <div>
                                <label className="mb-3 block text-sm font-medium">
                                    Type aanpassing
                                </label>

                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    {actionOptions.map((option) => {
                                        const Icon =
                                            option.value === "addition"
                                                ? Plus
                                                : option.value === "removal"
                                                  ? Minus
                                                  : Pencil;

                                        const isSelected =
                                            action === option.value;

                                        return (
                                            <button
                                                key={option.value}
                                                type="button"
                                                onClick={() =>
                                                    handleActionChange(
                                                        option.value,
                                                    )
                                                }
                                                aria-pressed={isSelected}
                                                className={`flex min-h-14 items-center justify-center gap-2 rounded-lg border px-3 py-3 text-sm font-medium transition-all ${
                                                    isSelected
                                                        ? "border-foreground bg-muted/60 text-foreground ring-1 ring-foreground"
                                                        : "border-border text-muted-foreground hover:border-foreground/40 hover:bg-muted/30 hover:text-foreground"
                                                }`}
                                            >
                                                <Icon
                                                    className="size-4 shrink-0"
                                                    strokeWidth={2}
                                                />
                                                <span>{option.label}</span>
                                            </button>
                                        );
                                    })}
                                </div>

                                {stockForm.errors.type && (
                                    <p className="mt-2 text-sm text-destructive">
                                        {stockForm.errors.type}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label
                                    htmlFor="stock-quantity"
                                    className="mb-2 block text-sm font-medium"
                                >
                                    {action === "correction"
                                        ? "Nieuwe totale voorraad"
                                        : "Hoeveelheid"}
                                </label>

                                <div className="relative">
                                    <input
                                        id="stock-quantity"
                                        type="number"
                                        inputMode={
                                            product.stock_unit === "package"
                                                ? "numeric"
                                                : "decimal"
                                        }
                                        step={
                                            product.stock_unit === "package"
                                                ? "1"
                                                : "0.001"
                                        }
                                        min="0"
                                        max="999999"
                                        required
                                        value={stockForm.data.quantity}
                                        onChange={(event) =>
                                            stockForm.setData(
                                                "quantity",
                                                event.target.value,
                                            )
                                        }
                                        placeholder="0"
                                        className="h-11 w-full rounded-lg border bg-background px-3 pr-16 text-sm outline-none focus:ring-2 focus:ring-ring"
                                    />

                                    <span className="absolute top-1/2 right-3 -translate-y-1/2 text-sm text-muted-foreground">
                                        {product.stock_unit_label}
                                    </span>
                                </div>

                                {stockForm.errors.quantity && (
                                    <p className="mt-2 text-sm text-destructive">
                                        {stockForm.errors.quantity}
                                    </p>
                                )}

                                {action === "correction" && (
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Bij een correctie geef je de exacte
                                        nieuwe fysieke voorraad op, niet het
                                        verschil.
                                    </p>
                                )}
                            </div>

                            <div>
                                <label
                                    htmlFor="stock-reason"
                                    className="mb-2 block text-sm font-medium"
                                >
                                    Reden{" "}
                                    <span className="font-normal text-muted-foreground">
                                        (optioneel)
                                    </span>
                                </label>

                                <textarea
                                    id="stock-reason"
                                    rows={3}
                                    maxLength={1000}
                                    value={stockForm.data.reason}
                                    onChange={(event) =>
                                        stockForm.setData(
                                            "reason",
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Bijvoorbeeld: nieuwe levering, beschadigde producten, inventariscorrectie..."
                                    className="w-full resize-y rounded-lg border bg-background p-3 text-sm outline-none focus:ring-2 focus:ring-ring"
                                />

                                {stockForm.errors.reason && (
                                    <p className="mt-2 text-sm text-destructive">
                                        {stockForm.errors.reason}
                                    </p>
                                )}
                            </div>

                            <div className="flex justify-end border-t pt-5">
                                <button
                                    type="submit"
                                    disabled={stockForm.processing}
                                    className="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <Save className="size-4" />

                                    {stockForm.processing
                                        ? "Bezig met opslaan..."
                                        : "Voorraad bijwerken"}
                                </button>
                            </div>
                        </form>
                    </div>

                    {/* Minimum stock */}
                    <div className="flex h-full min-w-0 flex-col rounded-xl border bg-card">
                        <div className="border-b p-5">
                            <div className="flex items-center gap-2">
                                <AlertTriangle className="size-5 text-amber-500" />

                                <h2 className="text-lg font-semibold">
                                    Minimumvoorraad
                                </h2>
                            </div>

                            <p className="mt-1 text-sm text-muted-foreground">
                                Stel in wanneer een waarschuwing voor lage
                                voorraad verschijnt.
                            </p>
                        </div>

                        <form
                            onSubmit={handleMinimumSubmit}
                            className="flex flex-1 flex-col gap-5 p-5"
                        >
                            <div>
                                <label
                                    htmlFor="minimum-quantity"
                                    className="mb-2 block text-sm font-medium"
                                >
                                    Minimumhoeveelheid
                                </label>

                                <div className="relative">
                                    <input
                                        id="minimum-quantity"
                                        type="number"
                                        inputMode={
                                            product.stock_unit === "package"
                                                ? "numeric"
                                                : "decimal"
                                        }
                                        step={
                                            product.stock_unit === "package"
                                                ? "1"
                                                : "0.001"
                                        }
                                        min="0"
                                        max="999999"
                                        required
                                        value={
                                            minimumForm.data.minimum_quantity
                                        }
                                        onChange={(event) =>
                                            minimumForm.setData(
                                                "minimum_quantity",
                                                event.target.value,
                                            )
                                        }
                                        className="h-11 w-full rounded-lg border bg-background px-3 pr-16 text-sm outline-none focus:ring-2 focus:ring-ring"
                                    />

                                    <span className="absolute top-1/2 right-3 -translate-y-1/2 text-sm text-muted-foreground">
                                        {product.stock_unit_label}
                                    </span>
                                </div>

                                {minimumForm.errors.minimum_quantity && (
                                    <p className="mt-2 text-sm text-destructive">
                                        {minimumForm.errors.minimum_quantity}
                                    </p>
                                )}
                            </div>

                            <div className="flex items-start gap-3 rounded-lg border bg-muted/30 p-3">
                                <AlertTriangle className="mt-0.5 size-4 shrink-0 text-muted-foreground" />

                                <p className="text-xs leading-relaxed text-muted-foreground">
                                    Je ontvangt een waarschuwing zodra de
                                    beschikbare voorraad onder of gelijk aan de
                                    ingestelde minimumhoeveelheid komt.
                                </p>
                            </div>

                            <button
                                type="submit"
                                disabled={minimumForm.processing}
                                className="mt-auto inline-flex h-10 w-full shrink-0 items-center justify-center gap-2 rounded-lg border border-border bg-muted/50 px-4 text-sm font-medium transition-colors hover:bg-muted disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Save className="size-4" />

                                {minimumForm.processing
                                    ? "Bezig met opslaan..."
                                    : "Minimumvoorraad opslaan"}
                            </button>
                        </form>
                    </div>
                </div>

                {/* Movement history */}
                <div className="overflow-hidden rounded-xl border bg-card">
                    <div className="border-b p-5">
                        <div className="flex items-center gap-2">
                            <History className="size-5 text-muted-foreground" />

                            <h2 className="text-lg font-semibold">
                                Voorraadhistoriek
                            </h2>
                        </div>

                        <p className="mt-1 text-sm text-muted-foreground">
                            Overzicht van alle geregistreerde
                            voorraadbewegingen.
                        </p>
                    </div>

                    {movements.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                            <div className="mb-4 flex size-14 items-center justify-center rounded-full bg-muted">
                                <History className="size-7 text-muted-foreground" />
                            </div>

                            <h3 className="text-lg font-semibold">
                                Nog geen voorraadbewegingen
                            </h3>

                            <p className="mt-2 text-sm text-muted-foreground">
                                Zodra de voorraad wordt aangepast, verschijnen
                                de wijzigingen hier.
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b bg-muted/40">
                                    <tr>
                                        <th className="px-5 py-3 font-medium">
                                            Datum
                                        </th>

                                        <th className="px-5 py-3 font-medium">
                                            Type
                                        </th>

                                        <th className="px-5 py-3 font-medium">
                                            Wijziging
                                        </th>

                                        <th className="px-5 py-3 font-medium">
                                            Voorraad na wijziging
                                        </th>

                                        <th className="px-5 py-3 font-medium">
                                            Gebruiker
                                        </th>

                                        <th className="px-5 py-3 font-medium">
                                            Reden
                                        </th>
                                    </tr>
                                </thead>

                                <tbody className="divide-y">
                                    {movements.data.map((movement) => {
                                        const physicalChange = Number(
                                            movement.quantity_change,
                                        );

                                        const reservedChange = Number(
                                            movement.reserved_quantity_change,
                                        );

                                        const change =
                                            physicalChange !== 0
                                                ? physicalChange
                                                : reservedChange;

                                        const isPositive = change > 0;

                                        return (
                                            <tr
                                                key={movement.id}
                                                className="hover:bg-muted/30"
                                            >
                                                <td className="whitespace-nowrap px-5 py-4 text-muted-foreground">
                                                    {formatDate(
                                                        movement.created_at,
                                                    )}
                                                </td>

                                                <td className="px-5 py-4">
                                                    <span className="inline-flex items-center gap-2 font-medium">
                                                        {isPositive ? (
                                                            <ArrowUpRight className="size-4 text-emerald-500" />
                                                        ) : change < 0 ? (
                                                            <ArrowDownRight className="size-4 text-red-500" />
                                                        ) : (
                                                            <History className="size-4 text-muted-foreground" />
                                                        )}

                                                        {getMovementLabel(
                                                            movement.type,
                                                        )}
                                                    </span>
                                                </td>

                                                <td className="whitespace-nowrap px-5 py-4">
                                                    <span
                                                        className={
                                                            change > 0
                                                                ? "font-semibold text-emerald-600 dark:text-emerald-400"
                                                                : change < 0
                                                                  ? "font-semibold text-red-600 dark:text-red-400"
                                                                  : "font-semibold"
                                                        }
                                                    >
                                                        {formatSignedQuantity(
                                                            change,
                                                        )}
                                                    </span>

                                                    <span className="ml-1 text-muted-foreground">
                                                        {
                                                            product.stock_unit_label
                                                        }
                                                    </span>

                                                    {physicalChange === 0 &&
                                                        reservedChange !==
                                                            0 && (
                                                            <div className="mt-1 text-xs text-muted-foreground">
                                                                Reservering
                                                            </div>
                                                        )}
                                                </td>

                                                <td className="whitespace-nowrap px-5 py-4">
                                                    {formatQuantity(
                                                        movement.quantity_after,
                                                    )}

                                                    <span className="ml-1 text-muted-foreground">
                                                        {
                                                            product.stock_unit_label
                                                        }
                                                    </span>
                                                </td>

                                                <td className="px-5 py-4">
                                                    {movement.user?.name ??
                                                        "Systeem"}
                                                </td>

                                                <td className="max-w-xs px-5 py-4 text-muted-foreground">
                                                    <span className="break-words">
                                                        {movement.reason ?? "—"}
                                                    </span>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {movements.last_page > 1 && (
                        <div className="flex flex-col gap-3 border-t px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-sm text-muted-foreground">
                                {movements.from}–{movements.to} van{" "}
                                {movements.total} bewegingen
                            </p>

                            <div className="flex flex-wrap gap-1">
                                {movements.links.map((link, index) => (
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
