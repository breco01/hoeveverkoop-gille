import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";

type CrateType = {
    id: number;
    name: string;
    deposit_cents: number;
    is_active: boolean;
    products_count: number;
};

type Product = {
    id: number;
    name: string;
    image_url: string | null;
    is_active: boolean;
};

type Props = {
    crateType: CrateType;
    products: Product[];
};

export default function Edit({ crateType, products }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: "Baktypes",
            href: "/admin/crate-types",
        },
        {
            title: crateType.name,
            href: `/admin/crate-types/${crateType.id}/edit`,
        },
    ];

    const { data, setData, put, processing, errors, isDirty } = useForm({
        name: crateType.name,
        deposit: (crateType.deposit_cents / 100).toFixed(2),
        is_active: crateType.is_active,
    });

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        put(`/admin/crate-types/${crateType.id}`);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Baktype bewerken - ${crateType.name}`} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {/* Paginatitel */}
                <div>
                    <h1 className="text-2xl font-semibold">Baktype bewerken</h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Wijzig de gegevens van het baktype{" "}
                        <span className="font-medium text-foreground">
                            {crateType.name}
                        </span>
                        .
                    </p>
                </div>

                {/* Formulier */}
                <form onSubmit={handleSubmit} className="max-w-3xl space-y-6">
                    <div className="overflow-hidden rounded-xl border bg-card">
                        <div className="border-b p-4">
                            <h2 className="font-semibold">Baktypegegevens</h2>

                            <p className="mt-1 text-sm text-muted-foreground">
                                Pas de naam, het waarborgbedrag of de
                                beschikbaarheid van dit baktype aan.
                            </p>
                        </div>

                        <div className="space-y-6 p-4">
                            {/* Naam */}
                            <div className="space-y-2">
                                <label
                                    htmlFor="name"
                                    className="block text-sm font-medium"
                                >
                                    Naam *
                                </label>

                                <input
                                    id="name"
                                    type="text"
                                    value={data.name}
                                    onChange={(event) =>
                                        setData("name", event.target.value)
                                    }
                                    maxLength={255}
                                    required
                                    autoFocus
                                    aria-invalid={Boolean(errors.name)}
                                    aria-describedby={
                                        errors.name ? "name-error" : undefined
                                    }
                                    className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none transition-colors placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring"
                                />

                                {errors.name && (
                                    <p
                                        id="name-error"
                                        className="text-sm text-destructive"
                                    >
                                        {errors.name}
                                    </p>
                                )}
                            </div>

                            {/* Waarborg */}
                            <div className="space-y-2">
                                <label
                                    htmlFor="deposit"
                                    className="block text-sm font-medium"
                                >
                                    Waarborgbedrag (€) *
                                </label>

                                <div className="relative">
                                    <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground">
                                        €
                                    </span>

                                    <input
                                        id="deposit"
                                        type="number"
                                        min="0"
                                        max="99999999.99"
                                        step="0.01"
                                        inputMode="decimal"
                                        value={data.deposit}
                                        onChange={(event) =>
                                            setData(
                                                "deposit",
                                                event.target.value,
                                            )
                                        }
                                        required
                                        aria-invalid={Boolean(errors.deposit)}
                                        aria-describedby={
                                            errors.deposit
                                                ? "deposit-error"
                                                : "deposit-help"
                                        }
                                        className="h-10 w-full rounded-md border border-input bg-background py-2 pr-3 pl-8 text-sm outline-none transition-colors placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>

                                <p
                                    id="deposit-help"
                                    className="text-xs text-muted-foreground"
                                >
                                    Het waarborgbedrag per bak, uitgedrukt in
                                    euro. Bijvoorbeeld 3,86.
                                </p>

                                {errors.deposit && (
                                    <p
                                        id="deposit-error"
                                        className="text-sm text-destructive"
                                    >
                                        {errors.deposit}
                                    </p>
                                )}
                            </div>

                            {/* Status */}
                            <div className="space-y-3 border-t pt-5">
                                <label className="flex cursor-pointer items-start gap-3">
                                    <input
                                        type="checkbox"
                                        checked={data.is_active}
                                        onChange={(event) =>
                                            setData(
                                                "is_active",
                                                event.target.checked,
                                            )
                                        }
                                        className="mt-1 size-4 rounded border-input accent-primary"
                                    />

                                    <span>
                                        <span className="block text-sm font-medium">
                                            Actief
                                        </span>

                                        <span className="mt-1 block text-sm text-muted-foreground">
                                            Actieve baktypes kunnen geselecteerd
                                            worden bij het aanmaken van
                                            producten. Inactieve baktypes
                                            blijven bewaard in het systeem.
                                        </span>
                                    </span>
                                </label>

                                {errors.is_active && (
                                    <p className="text-sm text-destructive">
                                        {errors.is_active}
                                    </p>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Gekoppelde producten */}
                    <div className="overflow-hidden rounded-xl border bg-card">
                        <div className="border-b p-4">
                            <h2 className="font-semibold">
                                Gekoppelde producten ({products.length})
                            </h2>

                            <p className="mt-1 text-sm text-muted-foreground">
                                Producten die momenteel aan dit baktype
                                gekoppeld zijn.
                            </p>
                        </div>

                        {products.length > 0 ? (
                            <div className="divide-y">
                                {products.map((product) => (
                                    <div
                                        key={product.id}
                                        className="flex items-center gap-4 p-4"
                                    >
                                        {/* Productafbeelding */}
                                        <div className="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-muted/30">
                                            {product.image_url ? (
                                                <img
                                                    src={product.image_url}
                                                    alt={product.name}
                                                    className="h-full w-full object-contain"
                                                    loading="lazy"
                                                />
                                            ) : (
                                                <span className="text-xs text-muted-foreground">
                                                    Geen foto
                                                </span>
                                            )}
                                        </div>

                                        {/* Productgegevens */}
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">
                                                {product.name}
                                            </p>

                                            <p
                                                className={
                                                    product.is_active
                                                        ? "mt-1 text-xs text-green-600 dark:text-green-400"
                                                        : "mt-1 text-xs text-muted-foreground"
                                                }
                                            >
                                                {product.is_active
                                                    ? "Actief"
                                                    : "Inactief"}
                                            </p>
                                        </div>

                                        {/* Product bewerken */}
                                        <Link
                                            href={`/admin/products/${product.id}/edit`}
                                            className="inline-flex shrink-0 items-center justify-center rounded-md border px-3 py-1.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                                        >
                                            Bewerken
                                        </Link>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <div className="p-8 text-center">
                                <p className="text-sm font-medium">
                                    Geen gekoppelde producten
                                </p>

                                <p className="mt-1 text-sm text-muted-foreground">
                                    Er zijn momenteel geen producten aan dit
                                    baktype gekoppeld.
                                </p>
                            </div>
                        )}
                    </div>

                    {products.length > 0 && (
                        <p className="text-sm text-muted-foreground">
                            Dit baktype kan niet verwijderd worden zolang er
                            producten aan gekoppeld zijn. Deactiveren blijft wel
                            mogelijk.
                        </p>
                    )}

                    {/* Actieknoppen */}
                    <div className="flex flex-wrap items-center justify-end gap-3">
                        <Link
                            href="/admin/crate-types"
                            className="inline-flex h-10 items-center justify-center rounded-md border px-4 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                        >
                            Annuleren
                        </Link>

                        <button
                            type="submit"
                            disabled={processing || !isDirty}
                            className="inline-flex h-10 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {processing ? "Opslaan..." : "Wijzigingen opslaan"}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
