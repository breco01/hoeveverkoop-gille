import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, router } from "@inertiajs/react";
import { Minus, Plus, ShoppingBasket, Trash2 } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";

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

const MAX_CRATES = 999;
const CONFIRM_CRATES = 10;

function parseCrateQuantity(value: string): number | null {
    if (!/^\d+$/.test(value)) return null;
    const quantity = Number(value);
    return Number.isSafeInteger(quantity) &&
        quantity >= 1 &&
        quantity <= MAX_CRATES
        ? quantity
        : null;
}

function ConfirmCartQuantityDialog({
    productName,
    quantity,
    onCancel,
    onConfirm,
}: {
    productName: string;
    quantity: number;
    onCancel: () => void;
    onConfirm: () => void;
}) {
    const dialogRef = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const dialog = dialogRef.current;
        if (!dialog) return;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    return createPortal(
        <dialog
            ref={dialogRef}
            onCancel={(event) => {
                event.preventDefault();
                onCancel();
            }}
            aria-labelledby="cart-confirm-title"
            aria-describedby="cart-confirm-description"
            className="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl border bg-card p-0 text-card-foreground shadow-2xl backdrop:bg-black/70"
        >
            <div className="space-y-4 p-6">
                <div className="flex items-center gap-4 sm:gap-5">
                    <img
                        src="/images/assistant/assistant-thinking.png"
                        alt=""
                        aria-hidden="true"
                        className="h-32 w-28 shrink-0 object-contain sm:h-44 sm:w-40"
                    />
                    <div className="min-w-0 space-y-2">
                        <h2
                            id="cart-confirm-title"
                            className="text-xl font-semibold tracking-tight"
                        >
                            Controleer je aantal bakken
                        </h2>
                        <p
                            id="cart-confirm-description"
                            className="text-sm leading-relaxed text-muted-foreground"
                        >
                            {/^(\d)\1+$/.test(String(quantity))
                                ? "Heb je misschien per ongeluk een cijfer dubbel getypt? Controleer even of dit aantal klopt."
                                : "Je hebt een vrij groot aantal bakken geselecteerd. Klopt dit aantal?"}
                        </p>
                    </div>
                </div>
                <div className="rounded-lg border bg-muted/40 px-4 py-3">
                    <p className="text-sm font-medium">{productName}</p>
                    <p className="mt-1 text-2xl font-semibold tabular-nums">
                        {quantity}{" "}
                        <span className="text-sm font-normal text-muted-foreground">
                            bakken
                        </span>
                    </p>
                </div>
                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        onClick={onCancel}
                        className="rounded-lg border px-4 py-2.5 text-sm font-medium hover:bg-muted"
                    >
                        Aantal aanpassen
                    </button>
                    <button
                        type="button"
                        onClick={onConfirm}
                        className="rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground hover:opacity-90"
                    >
                        Toch aanpassen
                    </button>
                </div>
            </div>
        </dialog>,
        document.body,
    );
}

function CartQuantityInput({
    item,
    disabled,
    onUpdate,
}: {
    item: CartItem;
    disabled: boolean;
    onUpdate: (item: CartItem, quantity: number) => void;
}) {
    const [value, setValue] = useState(String(item.quantity));
    const [pendingQuantity, setPendingQuantity] = useState<number | null>(null);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        setValue(String(item.quantity));
        setError(null);
    }, [item.quantity]);

    function commit(valueToSave: string, manual: boolean) {
        if (disabled || pendingQuantity !== null) return;
        const quantity = parseCrateQuantity(valueToSave);
        if (quantity === null) {
            setError("Vul een geheel aantal tussen 1 en 999 in.");
            setValue(String(item.quantity));
            return;
        }
        setValue(String(quantity));
        setError(null);
        if (quantity === item.quantity) return;
        if (manual && quantity >= CONFIRM_CRATES) {
            setPendingQuantity(quantity);
            return;
        }
        onUpdate(item, quantity);
    }

    function step(delta: number) {
        if (disabled || pendingQuantity !== null) return;
        const parsed = parseCrateQuantity(value);
        const next = Math.max(
            1,
            Math.min(MAX_CRATES, (parsed ?? item.quantity) + delta),
        );
        setValue(String(next));
        setError(null);
        if (next !== item.quantity) onUpdate(item, next);
    }

    return (
        <>
            {pendingQuantity !== null && (
                <ConfirmCartQuantityDialog
                    productName={item.name}
                    quantity={pendingQuantity}
                    onCancel={() => {
                        setPendingQuantity(null);
                        setValue(String(item.quantity));
                    }}
                    onConfirm={() => {
                        onUpdate(item, pendingQuantity);
                        setPendingQuantity(null);
                    }}
                />
            )}
            <div>
                <div className="flex w-fit items-center rounded-lg border">
                    <button
                        type="button"
                        onMouseDown={(event) => event.preventDefault()}
                        onClick={() => step(-1)}
                        disabled={disabled || item.quantity <= 1}
                        aria-label={`Eén bak minder ${item.name}`}
                        className="rounded-l-lg p-2 hover:bg-muted disabled:opacity-40"
                    >
                        <Minus size={16} />
                    </button>
                    <input
                        type="text"
                        inputMode="numeric"
                        autoComplete="off"
                        pattern="[0-9]*"
                        value={value}
                        onFocus={(event) => event.currentTarget.select()}
                        onChange={(event) => {
                            const next = event.target.value;
                            if (next === "" || /^\d{1,3}$/.test(next)) {
                                setValue(next);
                                setError(null);
                            }
                        }}
                        onBlur={() => commit(value, true)}
                        onKeyDown={(event) => {
                            if (event.key === "Enter") {
                                event.currentTarget.blur();
                            } else if (event.key === "Escape") {
                                setValue(String(item.quantity));
                                setError(null);
                                event.currentTarget.blur();
                            }
                        }}
                        disabled={disabled}
                        aria-label={`Aantal bakken ${item.name}`}
                        aria-invalid={error !== null}
                        className="w-12 bg-transparent px-0 text-center text-sm font-medium tabular-nums outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    />
                    <button
                        type="button"
                        onMouseDown={(event) => event.preventDefault()}
                        onClick={() => step(1)}
                        disabled={disabled || item.quantity >= MAX_CRATES}
                        aria-label={`Eén bak meer ${item.name}`}
                        className="rounded-r-lg p-2 hover:bg-muted disabled:opacity-40"
                    >
                        <Plus size={16} />
                    </button>
                </div>
                {error && (
                    <p role="alert" className="mt-1 text-xs text-destructive">
                        {error}
                    </p>
                )}
            </div>
        </>
    );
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
                                            <CartQuantityInput
                                                item={item}
                                                disabled={processingId !== null}
                                                onUpdate={updateQuantity}
                                            />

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
