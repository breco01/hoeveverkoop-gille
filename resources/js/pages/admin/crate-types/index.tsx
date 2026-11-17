import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, router } from "@inertiajs/react";
import { useState } from "react";

type CrateType = {
    id: number;
    name: string;
    deposit_cents: number;
    is_active: boolean;
    products_count: number;
};

type Props = {
    crateTypes: CrateType[];
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: "Baktypes",
        href: "/admin/crate-types",
    },
];

const formatDeposit = (cents: number): string => {
    return new Intl.NumberFormat("nl-BE", {
        style: "currency",
        currency: "EUR",
    }).format(cents / 100);
};

export default function Index({ crateTypes }: Props) {
    const [deletingId, setDeletingId] = useState<number | null>(null);

    const activeCount = crateTypes.filter(
        (crateType) => crateType.is_active,
    ).length;

    const handleDelete = (crateType: CrateType) => {
        if (crateType.products_count > 0) {
            return;
        }

        if (
            !window.confirm(
                `Ben je zeker dat je het baktype "${crateType.name}" wilt verwijderen?`,
            )
        ) {
            return;
        }

        router.delete(`/admin/crate-types/${crateType.id}`, {
            preserveScroll: true,
            onStart: () => setDeletingId(crateType.id),
            onFinish: () => setDeletingId(null),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Baktypes" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {/* Paginatitel en nieuw baktype */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold">Baktypes</h1>

                        <p className="mt-1 text-sm text-muted-foreground">
                            Beheer de baktypes en waarborgbedragen van
                            Hoeveverkoop Gille.
                        </p>
                    </div>

                    <Link
                        href="/admin/crate-types/create"
                        className="inline-flex items-center justify-center whitespace-nowrap rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        + Nieuw baktype
                    </Link>
                </div>

                {/* Baktypesoverzicht */}
                <div className="overflow-hidden rounded-xl border bg-card">
                    <div className="border-b p-4">
                        <h2 className="font-semibold">
                            Baktypes ({crateTypes.length})
                        </h2>

                        <p className="mt-1 text-xs text-muted-foreground">
                            {activeCount} actief
                            {" · "}
                            {crateTypes.length - activeCount} inactief
                        </p>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[650px] text-left text-sm">
                            <thead className="border-b bg-muted/50">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Baktype
                                    </th>

                                    <th className="px-4 py-3 text-right font-medium">
                                        Waarborg
                                    </th>

                                    <th className="px-4 py-3 text-center font-medium">
                                        Producten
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
                                {crateTypes.map((crateType) => (
                                    <tr
                                        key={crateType.id}
                                        className="border-b transition-colors last:border-0 hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3">
                                            <div className="font-medium">
                                                {crateType.name}
                                            </div>
                                        </td>

                                        <td className="px-4 py-3 text-right font-medium tabular-nums">
                                            {formatDeposit(
                                                crateType.deposit_cents,
                                            )}
                                        </td>

                                        <td className="px-4 py-3 text-center">
                                            {crateType.products_count}
                                        </td>

                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    crateType.is_active
                                                        ? "text-green-600 dark:text-green-400"
                                                        : "text-muted-foreground"
                                                }
                                            >
                                                {crateType.is_active
                                                    ? "Actief"
                                                    : "Inactief"}
                                            </span>
                                        </td>

                                        <td className="px-4 py-3">
                                            <div className="flex items-center justify-end gap-2">
                                                <Link
                                                    href={`/admin/crate-types/${crateType.id}/edit`}
                                                    className="inline-flex items-center justify-center rounded-md border px-3 py-1.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                                                >
                                                    Bewerken
                                                </Link>

                                                {crateType.products_count ===
                                                    0 && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            handleDelete(
                                                                crateType,
                                                            )
                                                        }
                                                        disabled={
                                                            deletingId !== null
                                                        }
                                                        className="inline-flex items-center justify-center rounded-md border border-destructive/40 px-3 py-1.5 text-sm font-medium text-destructive transition-colors hover:bg-destructive/10 disabled:cursor-not-allowed disabled:opacity-50"
                                                    >
                                                        {deletingId ===
                                                        crateType.id
                                                            ? "Verwijderen..."
                                                            : "Verwijderen"}
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>

                        {/* Geen baktypes gevonden */}
                        {crateTypes.length === 0 && (
                            <div className="p-10 text-center">
                                <p className="text-sm font-medium">
                                    Nog geen baktypes
                                </p>

                                <p className="mt-1 text-sm text-muted-foreground">
                                    Voeg je eerste baktype toe om van start te
                                    gaan.
                                </p>

                                <Link
                                    href="/admin/crate-types/create"
                                    className="mt-4 inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                                >
                                    + Eerste baktype toevoegen
                                </Link>
                            </div>
                        )}
                    </div>
                </div>

                <p className="text-sm text-muted-foreground">
                    Baktypes die aan producten gekoppeld zijn, kunnen niet
                    verwijderd worden. Je kunt ze wel deactiveren via Bewerken.
                </p>
            </div>
        </AppLayout>
    );
}
