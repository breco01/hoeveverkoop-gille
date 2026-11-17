import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, useForm } from "@inertiajs/react";
import { useMemo, useState } from "react";
import type { FormEvent } from "react";

type Customer = {
    id: number;
    company_name: string;
    is_active: boolean;
};

type DeliveryZone = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
    customers: {
        id: number;
    }[];
};

type Props = {
    zone: DeliveryZone;
    customers: Customer[];
};

type DeliveryZoneForm = {
    name: string;
    description: string;
    is_active: boolean;
    customer_ids: number[];
};

export default function Edit({ zone, customers }: Props) {
    const [search, setSearch] = useState("");

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: "Leverzonebeheer",
            href: "/admin/delivery-zones",
        },
        {
            title: zone.name,
            href: `/admin/delivery-zones/${zone.id}/edit`,
        },
    ];

    const { data, setData, put, processing, errors, isDirty } =
        useForm<DeliveryZoneForm>({
            name: zone.name,
            description: zone.description ?? "",
            is_active: zone.is_active,
            customer_ids: zone.customers.map((customer) => customer.id),
        });

    const filteredCustomers = useMemo(() => {
        const searchTerm = search.trim().toLocaleLowerCase("nl-BE");

        if (!searchTerm) {
            return customers;
        }

        return customers.filter((customer) =>
            customer.company_name
                .toLocaleLowerCase("nl-BE")
                .includes(searchTerm),
        );
    }, [customers, search]);

    const selectedCustomerIds = useMemo(
        () => new Set(data.customer_ids),
        [data.customer_ids],
    );

    const selectedCustomersCount = data.customer_ids.length;

    const allFilteredSelected =
        filteredCustomers.length > 0 &&
        filteredCustomers.every((customer) =>
            selectedCustomerIds.has(customer.id),
        );

    const toggleCustomer = (customerId: number) => {
        if (selectedCustomerIds.has(customerId)) {
            setData(
                "customer_ids",
                data.customer_ids.filter((id) => id !== customerId),
            );

            return;
        }

        setData("customer_ids", [...data.customer_ids, customerId]);
    };

    const selectFilteredCustomers = () => {
        const nextIds = new Set(data.customer_ids);

        filteredCustomers.forEach((customer) => {
            nextIds.add(customer.id);
        });

        setData("customer_ids", Array.from(nextIds));
    };

    const deselectFilteredCustomers = () => {
        const filteredIds = new Set(
            filteredCustomers.map((customer) => customer.id),
        );

        setData(
            "customer_ids",
            data.customer_ids.filter((id) => !filteredIds.has(id)),
        );
    };

    const clearSelection = () => {
        setData("customer_ids", []);
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (processing) {
            return;
        }

        put(`/admin/delivery-zones/${zone.id}`, {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Leverzone bewerken - ${zone.name}`} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {/* Paginatitel */}
                <div>
                    <h1 className="text-2xl font-semibold">
                        Leverzone bewerken
                    </h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Wijzig de gegevens en gekoppelde klanten van{" "}
                        <span className="font-medium text-foreground">
                            {zone.name}
                        </span>
                        .
                    </p>
                </div>

                <form
                    onSubmit={handleSubmit}
                    className="flex w-full max-w-5xl flex-col gap-6"
                >
                    {/* Algemene gegevens */}
                    <div className="overflow-hidden rounded-xl border bg-card">
                        <div className="border-b p-4">
                            <h2 className="font-semibold">Algemene gegevens</h2>

                            <p className="mt-1 text-xs text-muted-foreground">
                                Pas de naam, beschrijving en status van de
                                leverzone aan.
                            </p>
                        </div>

                        <div className="grid gap-5 p-4 md:p-6">
                            {/* Naam */}
                            <div className="space-y-2">
                                <label
                                    htmlFor="name"
                                    className="text-sm font-medium"
                                >
                                    Naam leverzone{" "}
                                    <span className="text-destructive">*</span>
                                </label>

                                <input
                                    id="name"
                                    type="text"
                                    value={data.name}
                                    onChange={(event) =>
                                        setData("name", event.target.value)
                                    }
                                    placeholder="Bijvoorbeeld: Overijse - Hoeilaart - Tervuren"
                                    required
                                    maxLength={255}
                                    aria-invalid={Boolean(errors.name)}
                                    className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none transition-colors placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring"
                                />

                                {errors.name && (
                                    <p className="text-sm text-destructive">
                                        {errors.name}
                                    </p>
                                )}
                            </div>

                            {/* Beschrijving */}
                            <div className="space-y-2">
                                <label
                                    htmlFor="description"
                                    className="text-sm font-medium"
                                >
                                    Beschrijving
                                </label>

                                <textarea
                                    id="description"
                                    value={data.description}
                                    onChange={(event) =>
                                        setData(
                                            "description",
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Optionele omschrijving van de leverzone..."
                                    rows={3}
                                    maxLength={2000}
                                    aria-invalid={Boolean(errors.description)}
                                    className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none transition-colors placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring"
                                />

                                {errors.description && (
                                    <p className="text-sm text-destructive">
                                        {errors.description}
                                    </p>
                                )}
                            </div>

                            {/* Actieve status */}
                            <div className="flex items-start gap-3 rounded-lg border p-4">
                                <input
                                    id="is_active"
                                    type="checkbox"
                                    checked={data.is_active}
                                    onChange={(event) =>
                                        setData(
                                            "is_active",
                                            event.target.checked,
                                        )
                                    }
                                    className="mt-0.5 h-4 w-4 rounded border-input accent-primary"
                                />

                                <div>
                                    <label
                                        htmlFor="is_active"
                                        className="cursor-pointer text-sm font-medium"
                                    >
                                        Leverzone is actief
                                    </label>

                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Inactieve leverzones worden later niet
                                        aangeboden bij het kiezen van een
                                        levermoment.
                                    </p>
                                </div>
                            </div>

                            {errors.is_active && (
                                <p className="text-sm text-destructive">
                                    {errors.is_active}
                                </p>
                            )}
                        </div>
                    </div>

                    {/* Klanten koppelen */}
                    <div className="overflow-hidden rounded-xl border bg-card">
                        <div className="border-b p-4">
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 className="font-semibold">
                                        Zakelijke klanten
                                    </h2>

                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Beheer de klanten die tot deze leverzone
                                        behoren.
                                    </p>
                                </div>

                                <span className="text-sm font-medium text-muted-foreground">
                                    {selectedCustomersCount} van{" "}
                                    {customers.length} geselecteerd
                                </span>
                            </div>
                        </div>

                        {/* Zoekfunctie */}
                        <div className="space-y-4 border-b p-4">
                            <input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Zoek op bedrijfsnaam..."
                                aria-label="Zakelijke klanten zoeken"
                                className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none transition-colors placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring"
                            />

                            <div className="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    onClick={
                                        allFilteredSelected
                                            ? deselectFilteredCustomers
                                            : selectFilteredCustomers
                                    }
                                    disabled={filteredCustomers.length === 0}
                                    className="inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {allFilteredSelected
                                        ? "Getoonde klanten deselecteren"
                                        : "Getoonde klanten selecteren"}
                                </button>

                                <button
                                    type="button"
                                    onClick={clearSelection}
                                    disabled={selectedCustomersCount === 0}
                                    className="inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    Selectie wissen
                                </button>

                                {search.trim() && (
                                    <span className="text-xs text-muted-foreground">
                                        {filteredCustomers.length}{" "}
                                        zoekresultaten
                                    </span>
                                )}
                            </div>
                        </div>

                        {/* Klantenlijst */}
                        <div className="max-h-[420px] overflow-y-auto">
                            {filteredCustomers.length > 0 ? (
                                <div className="divide-y">
                                    {filteredCustomers.map((customer) => {
                                        const selected =
                                            selectedCustomerIds.has(
                                                customer.id,
                                            );

                                        return (
                                            <label
                                                key={customer.id}
                                                className="flex cursor-pointer items-center gap-3 px-4 py-3 transition-colors hover:bg-muted/30"
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={selected}
                                                    onChange={() =>
                                                        toggleCustomer(
                                                            customer.id,
                                                        )
                                                    }
                                                    className="h-4 w-4 shrink-0 rounded border-input accent-primary"
                                                />

                                                <span className="min-w-0 flex-1 text-sm font-medium">
                                                    {customer.company_name}
                                                </span>

                                                <span
                                                    className={
                                                        customer.is_active
                                                            ? "shrink-0 text-xs text-green-600 dark:text-green-400"
                                                            : "shrink-0 text-xs text-muted-foreground"
                                                    }
                                                >
                                                    {customer.is_active
                                                        ? "Actief"
                                                        : "Inactief"}
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>
                            ) : (
                                <div className="p-10 text-center">
                                    <p className="text-sm font-medium">
                                        {customers.length === 0
                                            ? "Nog geen zakelijke klanten"
                                            : "Geen klanten gevonden"}
                                    </p>

                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {customers.length === 0
                                            ? "Voeg eerst zakelijke klanten toe via het klantenbeheer."
                                            : "Probeer een andere zoekterm."}
                                    </p>

                                    {search && (
                                        <button
                                            type="button"
                                            onClick={() => setSearch("")}
                                            className="mt-4 text-sm font-medium underline underline-offset-4 hover:text-primary"
                                        >
                                            Zoekopdracht wissen
                                        </button>
                                    )}
                                </div>
                            )}
                        </div>

                        {/* Geselecteerde klanten */}
                        <div className="border-t bg-muted/20 p-4">
                            <p className="text-sm font-medium">
                                {selectedCustomersCount === 0
                                    ? "Nog geen klanten geselecteerd"
                                    : `${selectedCustomersCount} klant${selectedCustomersCount === 1 ? "" : "en"} geselecteerd`}
                            </p>

                            <p className="mt-1 text-xs text-muted-foreground">
                                Een klant mag aan meerdere leverzones gekoppeld
                                zijn. Wijzigingen aan deze selectie worden
                                opgeslagen wanneer je het formulier bewaart.
                            </p>

                            {errors.customer_ids && (
                                <p className="mt-2 text-sm text-destructive">
                                    {errors.customer_ids}
                                </p>
                            )}

                            {Object.entries(errors)
                                .filter(([key]) =>
                                    key.startsWith("customer_ids."),
                                )
                                .map(([key, message]) => (
                                    <p
                                        key={key}
                                        className="mt-2 text-sm text-destructive"
                                    >
                                        {message}
                                    </p>
                                ))}
                        </div>
                    </div>

                    {/* Formulieracties */}
                    <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <Link
                            href="/admin/delivery-zones"
                            className="inline-flex h-10 items-center justify-center rounded-md border px-4 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                        >
                            Annuleren
                        </Link>

                        <button
                            type="submit"
                            disabled={processing || !isDirty}
                            className="inline-flex h-10 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {processing
                                ? "Wijzigingen opslaan..."
                                : "Wijzigingen opslaan"}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
