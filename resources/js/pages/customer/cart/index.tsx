import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, router } from "@inertiajs/react";
import { Minus, Plus, ShoppingBasket, Trash2 } from "lucide-react";
import { useState } from "react";

type CartItem = {
    product_id: number;
    name: string;
    slug: string;
    image_url: string | null;
    stock_unit: "package" | "kg";
    unit: string;
    unit_quantity: string | number;
    packages_per_crate: number | null;
    kg_per_crate: string | number | null;
    quantity: number;
    crate_price: number;
    line_total: number;
    crate_type_id: number;
    crate_type_name: string;
    deposit_per_crate: number;
    line_deposit: number;
};

type DepositBreakdown = {
    crate_type_id: number;
    name: string;
    quantity: number;
    deposit_per_crate: number;
    total: number;
};

type Props = {
    items: CartItem[];
    subtotal: number;
    deposit_total: number;
    deposit_breakdown: DepositBreakdown[];
    grand_total: number;
    total_crates: number;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Dashboard", href: "/customer" },
    { title: "Assortiment", href: "/customer/products" },
    { title: "Winkelmandje", href: "/customer/cart" },
];

const priceFormatter = new Intl.NumberFormat("nl-BE", {
    style: "currency",
    currency: "EUR",
});

const quantityFormatter = new Intl.NumberFormat("nl-BE", {
    maximumFractionDigits: 3,
});

function getCrateContents(item: CartItem): string {
    if (item.stock_unit === "package") {
        return `${quantityFormatter.format(Number(item.packages_per_crate))} zakken van ${quantityFormatter.format(Number(item.unit_quantity))} ${item.unit}`;
    }

    return `${quantityFormatter.format(Number(item.kg_per_crate))} kg`;
}

export default function Index({
    items,
    subtotal,
    deposit_total,
    deposit_breakdown,
    grand_total,
    total_crates,
}: Props) {
    const [processingId, setProcessingId] = useState<number | null>(null);

    function updateQuantity(item: CartItem, quantity: number) {
        if (processingId !== null || quantity < 1 || quantity > 999) {
            return;
        }

        setProcessingId(item.product_id);

        router.patch(
            `/customer/cart/${item.product_id}`,
            { quantity },
            {
                preserveScroll: true,
                onFinish: () => setProcessingId(null),
            },
        );
    }

    function removeItem(item: CartItem) {
        if (processingId !== null) {
            return;
        }

        setProcessingId(item.product_id);

        router.delete(`/customer/cart/${item.product_id}`, {
            preserveScroll: true,
            onFinish: () => setProcessingId(null),
        });
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Winkelmandje" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold">
                        Mijn winkelmandje
                    </h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Controleer je producten en het aantal bakken.
                    </p>
                </div>

                {items.length === 0 ? (
                    <div className="flex flex-col items-center gap-4 rounded-xl border bg-card px-6 py-16 text-center">
                        <ShoppingBasket
                            size={40}
                            className="text-muted-foreground"
                        />

                        <div>
                            <h2 className="text-lg font-semibold">
                                Je winkelmandje is leeg
                            </h2>

                            <p className="mt-1 text-sm text-muted-foreground">
                                Voeg producten toe vanuit ons assortiment.
                            </p>
                        </div>

                        <Link
                            href="/customer/products"
                            className="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                        >
                            Bekijk het assortiment
                        </Link>
                    </div>
                ) : (
                    <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                        <div className="space-y-4">
                            {items.map((item) => (
                                <article
                                    key={item.product_id}
                                    className="flex flex-col gap-4 rounded-xl border bg-card p-4 sm:flex-row"
                                >
                                    <div className="flex h-36 w-full shrink-0 items-center justify-center overflow-hidden rounded-lg bg-muted sm:h-32 sm:w-36">
                                        {item.image_url ? (
                                            <img
                                                src={item.image_url}
                                                alt={item.name}
                                                className="h-full w-full object-cover"
                                            />
                                        ) : (
                                            <ShoppingBasket
                                                size={32}
                                                className="text-muted-foreground"
                                            />
                                        )}
                                    </div>

                                    <div className="flex min-w-0 flex-1 flex-col gap-3">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <h2 className="font-semibold">
                                                    {item.name}
                                                </h2>

                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    {getCrateContents(item)} per
                                                    bak
                                                </p>

                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    {priceFormatter.format(
                                                        item.crate_price,
                                                    )}{" "}
                                                    per bak
                                                </p>

                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    {item.crate_type_name} ·{" "}
                                                    {priceFormatter.format(
                                                        item.deposit_per_crate,
                                                    )}{" "}
                                                    waarborg per bak
                                                </p>
                                            </div>

                                            <button
                                                type="button"
                                                onClick={() => removeItem(item)}
                                                disabled={processingId !== null}
                                                aria-label={`${item.name} verwijderen`}
                                                title="Verwijderen"
                                                className="rounded-lg p-2 text-muted-foreground hover:bg-muted hover:text-destructive disabled:opacity-50"
                                            >
                                                <Trash2 size={18} />
                                            </button>
                                        </div>

                                        <div className="mt-auto flex flex-wrap items-center justify-between gap-3">
                                            <div className="flex items-center rounded-lg border">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        updateQuantity(
                                                            item,
                                                            item.quantity - 1,
                                                        )
                                                    }
                                                    disabled={
                                                        processingId !== null ||
                                                        item.quantity <= 1
                                                    }
                                                    aria-label="Eén bak minder"
                                                    className="rounded-l-lg p-2 hover:bg-muted disabled:opacity-40"
                                                >
                                                    <Minus size={16} />
                                                </button>

                                                <span className="min-w-12 px-2 text-center text-sm font-medium tabular-nums">
                                                    {item.quantity}
                                                </span>

                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        updateQuantity(
                                                            item,
                                                            item.quantity + 1,
                                                        )
                                                    }
                                                    disabled={
                                                        processingId !== null ||
                                                        item.quantity >= 999
                                                    }
                                                    aria-label="Eén bak meer"
                                                    className="rounded-r-lg p-2 hover:bg-muted disabled:opacity-40"
                                                >
                                                    <Plus size={16} />
                                                </button>
                                            </div>

                                            <div className="text-right">
                                                <p className="text-lg font-semibold tabular-nums">
                                                    {priceFormatter.format(
                                                        item.line_total,
                                                    )}
                                                </p>
                                                
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    +{" "}
                                                    {priceFormatter.format(
                                                        item.line_deposit,
                                                    )}{" "}
                                                    waarborg
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            ))}

                            <Link
                                href="/customer/products"
                                className="inline-block text-sm font-medium underline underline-offset-4"
                            >
                                Verder winkelen
                            </Link>
                        </div>

                        <aside className="rounded-xl border bg-card p-5">
                            <h2 className="text-lg font-semibold">
                                Besteloverzicht
                            </h2>

                            <div className="mt-5 space-y-4 text-sm">
                                <div className="flex items-center justify-between gap-4">
                                    <span className="text-muted-foreground">
                                        Aantal bakken
                                    </span>
                                    <span className="font-medium tabular-nums">
                                        {total_crates}
                                    </span>
                                </div>

                                <div className="flex items-center justify-between gap-4 border-t pt-4">
                                    <span className="text-muted-foreground">
                                        Subtotaal producten
                                    </span>
                                    <span className="font-medium tabular-nums">
                                        {priceFormatter.format(subtotal)}
                                    </span>
                                </div>

                                <div className="space-y-3 border-t pt-4">
                                    <div className="flex items-center justify-between gap-4">
                                        <span className="font-medium">
                                            Leeggoedwaarborg
                                        </span>
                                        <span className="font-medium tabular-nums">
                                            {priceFormatter.format(
                                                deposit_total,
                                            )}
                                        </span>
                                    </div>

                                    <div className="space-y-2 pl-2">
                                        {deposit_breakdown.map((deposit) => (
                                            <div
                                                key={deposit.crate_type_id}
                                                className="flex items-start justify-between gap-3 text-xs text-muted-foreground"
                                            >
                                                <span>
                                                    {deposit.name} ·{" "}
                                                    {deposit.quantity} ×{" "}
                                                    {priceFormatter.format(
                                                        deposit.deposit_per_crate,
                                                    )}
                                                </span>
                                                <span className="shrink-0 tabular-nums">
                                                    {priceFormatter.format(
                                                        deposit.total,
                                                    )}
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                </div>

                                <div className="flex items-start justify-between gap-4 border-t pt-4">
                                    <span className="font-semibold">
                                        Totaal inclusief waarborg
                                    </span>
                                    <span className="text-lg font-semibold tabular-nums">
                                        {priceFormatter.format(grand_total)}
                                    </span>
                                </div>
                            </div>

                            <p className="mt-4 text-xs leading-relaxed text-muted-foreground">
                                De leeggoedwaarborg wordt afzonderlijk
                                aangerekend en is terugbetaalbaar bij inlevering
                                van de bakken.
                            </p>

                            <button
                                type="button"
                                disabled
                                className="mt-5 w-full cursor-not-allowed rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground opacity-50"
                            >
                                Verder naar levermoment
                            </button>

                            <p className="mt-2 text-center text-xs text-muted-foreground">
                                Binnenkort beschikbaar
                            </p>
                        </aside>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
