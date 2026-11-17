import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: "Baktypes",
        href: "/admin/crate-types",
    },
    {
        title: "Nieuw baktype",
        href: "/admin/crate-types/create",
    },
];

export default function Create() {
    const { data, setData, post, processing, errors } = useForm({
        name: "",
        deposit: "",
        is_active: true,
    });

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        post("/admin/crate-types");
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Nieuw baktype" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {/* Paginatitel */}
                <div>
                    <h1 className="text-2xl font-semibold">Nieuw baktype</h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Voeg een nieuw baktype toe aan Hoeveverkoop Gille.
                    </p>
                </div>

                {/* Formulier */}
                <form onSubmit={handleSubmit} className="max-w-3xl space-y-6">
                    <div className="overflow-hidden rounded-xl border bg-card">
                        <div className="border-b p-4">
                            <h2 className="font-semibold">Baktypegegevens</h2>

                            <p className="mt-1 text-sm text-muted-foreground">
                                Vul de naam en het waarborgbedrag van het nieuwe
                                baktype in.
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
                                    placeholder="Bijvoorbeeld: Groen 300"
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
                                        placeholder="3,86"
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
                                            producten.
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
                            disabled={processing}
                            className="inline-flex h-10 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {processing ? "Opslaan..." : "Baktype toevoegen"}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
