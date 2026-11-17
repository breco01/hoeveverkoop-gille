import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, router } from "@inertiajs/react";
import { useState } from "react";

type DeliveryZone = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
    customers_count: number;
    delivery_slots_count: number;
};

type Props = {
    zones: DeliveryZone[];
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: "Leverzonebeheer",
        href: "/admin/delivery-zones",
    },
];

export default function Index({ zones }: Props) {
    const [deletingZoneId, setDeletingZoneId] = useState<number | null>(null);

    const activeZones = zones.filter((zone) => zone.is_active).length;

    const totalCustomers = zones.reduce(
        (total, zone) => total + zone.customers_count,
        0,
    );

    const handleDelete = (zone: DeliveryZone) => {
        if (zone.delivery_slots_count > 0) {
            return;
        }

        const confirmed = window.confirm(
            `Weet je zeker dat je de leverzone "${zone.name}" wilt verwijderen?\n\nDe koppelingen met zakelijke klanten worden eveneens verwijderd.`,
        );

        if (!confirmed) {
            return;
        }

        router.delete(`/admin/delivery-zones/${zone.id}`, {
            preserveScroll: true,
            onStart: () => setDeletingZoneId(zone.id),
            onFinish: () => setDeletingZoneId(null),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Leverzonebeheer" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {/* Paginatitel en nieuwe leverzone */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Leverzonebeheer
                        </h1>

                        <p className="mt-1 text-sm text-muted-foreground">
                            Beheer de leverzones en hun gekoppelde zakelijke
                            klanten.
                        </p>
                    </div>

                    <Link
                        href="/admin/delivery-zones/create"
                        className="inline-flex items-center justify-center whitespace-nowrap rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        + Nieuwe leverzone
                    </Link>
                </div>

                {/* Overzichtscijfers */}
                <div className="grid gap-4 sm:grid-cols-3">
                    <div className="rounded-xl border bg-card p-4">
                        <p className="text-sm text-muted-foreground">
                            Totaal leverzones
                        </p>

                        <p className="mt-2 text-2xl font-semibold">
                            {zones.length}
                        </p>
                    </div>

                    <div className="rounded-xl border bg-card p-4">
                        <p className="text-sm text-muted-foreground">
                            Actieve leverzones
                        </p>

                        <p className="mt-2 text-2xl font-semibold">
                            {activeZones}
                        </p>
                    </div>

                    <div className="rounded-xl border bg-card p-4">
                        <p className="text-sm text-muted-foreground">
                            Klant-zonekoppelingen
                        </p>

                        <p className="mt-2 text-2xl font-semibold">
                            {totalCustomers}
                        </p>
                    </div>
                </div>

                {/* Leverzoneoverzicht */}
                <div className="overflow-hidden rounded-xl border bg-card">
                    <div className="border-b p-4">
                        <h2 className="font-semibold">
                            Leverzones ({zones.length})
                        </h2>

                        <p className="mt-1 text-xs text-muted-foreground">
                            Een zakelijke klant kan aan meerdere leverzones
                            gekoppeld worden.
                        </p>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[850px] text-left text-sm">
                            <thead className="border-b bg-muted/50">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Leverzone
                                    </th>

                                    <th className="px-4 py-3 font-medium">
                                        Beschrijving
                                    </th>

                                    <th className="px-4 py-3 text-center font-medium">
                                        Klanten
                                    </th>

                                    <th className="px-4 py-3 text-center font-medium">
                                        Levermomenten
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
                                {zones.map((zone) => (
                                    <tr
                                        key={zone.id}
                                        className="border-b transition-colors last:border-0 hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            {zone.name}
                                        </td>

                                        <td className="max-w-xs px-4 py-3">
                                            <span className="block truncate text-muted-foreground">
                                                {zone.description || "—"}
                                            </span>
                                        </td>

                                        <td className="px-4 py-3 text-center">
                                            {zone.customers_count}
                                        </td>

                                        <td className="px-4 py-3 text-center">
                                            {zone.delivery_slots_count}
                                        </td>

                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    zone.is_active
                                                        ? "text-green-600 dark:text-green-400"
                                                        : "text-muted-foreground"
                                                }
                                            >
                                                {zone.is_active
                                                    ? "Actief"
                                                    : "Inactief"}
                                            </span>
                                        </td>

                                        <td className="px-4 py-3">
                                            <div className="flex items-center justify-end gap-2">
                                                <Link
                                                    href={`/admin/delivery-zones/${zone.id}/edit`}
                                                    className="inline-flex items-center justify-center rounded-md border px-3 py-1.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                                                >
                                                    Bewerken
                                                </Link>

                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleDelete(zone)
                                                    }
                                                    disabled={
                                                        zone.delivery_slots_count >
                                                            0 ||
                                                        deletingZoneId !== null
                                                    }
                                                    title={
                                                        zone.delivery_slots_count >
                                                        0
                                                            ? "Deze leverzone heeft levermomenten en kan niet verwijderd worden."
                                                            : "Leverzone verwijderen"
                                                    }
                                                    className="inline-flex items-center justify-center rounded-md border border-destructive/30 px-3 py-1.5 text-sm font-medium text-destructive transition-colors hover:bg-destructive/10 disabled:cursor-not-allowed disabled:opacity-40"
                                                >
                                                    {deletingZoneId === zone.id
                                                        ? "Verwijderen..."
                                                        : "Verwijderen"}
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>

                        {/* Geen leverzones gevonden */}
                        {zones.length === 0 && (
                            <div className="p-10 text-center">
                                <p className="text-sm font-medium">
                                    Nog geen leverzones
                                </p>

                                <p className="mt-1 text-sm text-muted-foreground">
                                    Maak je eerste leverzone aan en koppel er
                                    zakelijke klanten aan.
                                </p>

                                <Link
                                    href="/admin/delivery-zones/create"
                                    className="mt-4 inline-flex items-center justify-center rounded-md border px-4 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                                >
                                    + Nieuwe leverzone
                                </Link>
                            </div>
                        )}
                    </div>
                </div>

                {/* Totaal aantal zones */}
                <p className="text-sm text-muted-foreground">
                    {zones.length === 0
                        ? "Nog geen leverzones aangemaakt"
                        : `${zones.length} leverzone${zones.length === 1 ? "" : "s"} in totaal`}
                </p>
            </div>
        </AppLayout>
    );
}
