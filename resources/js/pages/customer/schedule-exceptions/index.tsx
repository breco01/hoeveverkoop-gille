import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, router, useForm } from "@inertiajs/react";
import {
    CalendarDays,
    CalendarOff,
    Clock3,
    Plus,
    Trash2,
    Truck,
    Store,
    X,
} from "lucide-react";
import { useState } from "react";
import type { FormEvent } from "react";

type Customer = {
    id: number;
    company_name: string;
};

type ScheduleException = {
    id: number;
    date: string;
    type: "opening" | "delivery";
    is_closed: boolean;
    start_time: string | null;
    end_time: string | null;
    reason: string | null;
};

type Props = {
    customer: Customer;
    exceptions: ScheduleException[];
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: "Mijn overzicht",
        href: "/customer",
    },
    {
        title: "Openingsuren & leveringen",
        href: "/customer/weekly-schedule",
    },
    {
        title: "Uitzonderingen",
        href: "/customer/schedule-exceptions",
    },
];

function formatDate(value: string): string {
    const date = value.slice(0, 10);
    const [year, month, day] = date.split("-");

    return `${day}/${month}/${year}`;
}

function formatTime(value: string | null): string {
    return value?.slice(0, 5) ?? "";
}

function getToday(): string {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, "0");
    const day = String(now.getDate()).padStart(2, "0");

    return `${year}-${month}-${day}`;
}

export default function ScheduleExceptionsIndex({
    customer,
    exceptions,
}: Props) {
    const [showForm, setShowForm] = useState(false);
    const [deletingId, setDeletingId] = useState<number | null>(null);

    const today = getToday();

    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm({
            start_date: today,
            end_date: today,
            type: "opening" as "opening" | "delivery",
            is_closed: true,
            start_time: "",
            end_time: "",
            reason: "",
        });

    const sortedExceptions = [...exceptions].sort((a, b) => {
        const dateComparison = a.date.localeCompare(b.date);

        if (dateComparison !== 0) {
            return dateComparison;
        }

        return a.type.localeCompare(b.type);
    });

    const upcomingExceptions = sortedExceptions.filter(
        (exception) => exception.date.slice(0, 10) >= today,
    );

    const pastExceptions = sortedExceptions.filter(
        (exception) => exception.date.slice(0, 10) < today,
    );

    function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        post("/customer/schedule-exceptions", {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                clearErrors();
                setShowForm(false);
            },
        });
    }

    function handleDelete(id: number) {
        if (
            !window.confirm(
                "Ben je zeker dat je deze uitzondering wilt verwijderen?",
            )
        ) {
            return;
        }

        setDeletingId(id);

        router.delete(`/customer/schedule-exceptions/${id}`, {
            preserveScroll: true,
            onFinish: () => setDeletingId(null),
        });
    }

    function renderException(exception: ScheduleException) {
        const isOpening = exception.type === "opening";

        return (
            <div
                key={exception.id}
                className="flex flex-wrap items-center justify-between gap-4 border-b px-5 py-4 last:border-b-0"
            >
                <div className="flex min-w-0 items-start gap-3">
                    <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                        {exception.is_closed ? (
                            <CalendarOff className="size-5 text-muted-foreground" />
                        ) : isOpening ? (
                            <Store className="size-5 text-muted-foreground" />
                        ) : (
                            <Truck className="size-5 text-muted-foreground" />
                        )}
                    </div>

                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="font-medium">
                                {formatDate(exception.date)}
                            </span>

                            <span className="rounded-full border px-2 py-0.5 text-xs text-muted-foreground">
                                {isOpening ? "Openingsuren" : "Leveringen"}
                            </span>
                        </div>

                        <p className="mt-1 text-sm">
                            {exception.is_closed
                                ? isOpening
                                    ? "Uitzonderlijk gesloten"
                                    : "Geen leveringen mogelijk"
                                : `${formatTime(exception.start_time)} – ${formatTime(exception.end_time)}`}
                        </p>

                        {exception.reason && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                {exception.reason}
                            </p>
                        )}
                    </div>
                </div>

                <button
                    type="button"
                    onClick={() => handleDelete(exception.id)}
                    disabled={deletingId !== null}
                    aria-label={`Uitzondering van ${formatDate(exception.date)} verwijderen`}
                    title="Verwijderen"
                    className="inline-flex size-9 items-center justify-center rounded-lg border text-muted-foreground transition-colors hover:border-destructive/40 hover:bg-destructive/10 hover:text-destructive disabled:opacity-50"
                >
                    <Trash2 className="size-4" />
                </button>
            </div>
        );
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Uitzonderlijke openingsuren en vakanties" />

            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href="/customer/weekly-schedule"
                            className="text-sm text-muted-foreground hover:underline"
                        >
                            ← Terug naar openingsuren
                        </Link>

                        <h1 className="mt-4 text-2xl font-semibold">
                            Vakanties & uitzonderingen
                        </h1>

                        <p className="mt-1 text-sm text-muted-foreground">
                            Beheer afwijkende openingsuren, sluitingsdagen en
                            levervensters voor {customer.company_name}.
                        </p>
                    </div>

                    <button
                        type="button"
                        onClick={() => {
                            clearErrors();
                            setShowForm((previous) => !previous);
                        }}
                        className="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                    >
                        {showForm ? (
                            <>
                                <X className="size-4" />
                                Sluiten
                            </>
                        ) : (
                            <>
                                <Plus className="size-4" />
                                Uitzondering toevoegen
                            </>
                        )}
                    </button>
                </div>

                {showForm && (
                    <section className="rounded-xl border bg-card p-5 shadow-sm">
                        <div className="mb-5">
                            <h2 className="text-lg font-semibold">
                                Nieuwe uitzondering
                            </h2>

                            <p className="mt-1 text-sm text-muted-foreground">
                                Kies een datum of periode en geef aan wat er
                                uitzonderlijk verandert.
                            </p>
                        </div>

                        <form onSubmit={handleSubmit} className="space-y-5">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <label
                                        htmlFor="start_date"
                                        className="text-sm font-medium"
                                    >
                                        Van
                                    </label>

                                    <input
                                        id="start_date"
                                        type="date"
                                        required
                                        value={data.start_date}
                                        onChange={(event) => {
                                            const value = event.target.value;

                                            setData((previous) => ({
                                                ...previous,
                                                start_date: value,
                                                end_date:
                                                    previous.end_date < value
                                                        ? value
                                                        : previous.end_date,
                                            }));
                                        }}
                                        className="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                                    />

                                    {errors.start_date && (
                                        <p className="text-sm text-destructive">
                                            {errors.start_date}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <label
                                        htmlFor="end_date"
                                        className="text-sm font-medium"
                                    >
                                        Tot en met
                                    </label>

                                    <input
                                        id="end_date"
                                        type="date"
                                        min={data.start_date}
                                        required
                                        value={data.end_date}
                                        onChange={(event) =>
                                            setData(
                                                "end_date",
                                                event.target.value,
                                            )
                                        }
                                        className="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                                    />

                                    {errors.end_date && (
                                        <p className="text-sm text-destructive">
                                            {errors.end_date}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="space-y-2">
                                <label
                                    htmlFor="exception_type"
                                    className="text-sm font-medium"
                                >
                                    Waarvoor geldt de uitzondering?
                                </label>

                                <select
                                    id="exception_type"
                                    value={data.type}
                                    onChange={(event) =>
                                        setData(
                                            "type",
                                            event.target.value as
                                                | "opening"
                                                | "delivery",
                                        )
                                    }
                                    className="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                                >
                                    <option value="opening">
                                        Openingsuren
                                    </option>
                                    <option value="delivery">
                                        Levervensters
                                    </option>
                                </select>

                                {errors.type && (
                                    <p className="text-sm text-destructive">
                                        {errors.type}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-3">
                                <p className="text-sm font-medium">
                                    Beschikbaarheid
                                </p>

                                <div className="grid gap-3 sm:grid-cols-2">
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setData("is_closed", true)
                                        }
                                        aria-pressed={data.is_closed}
                                        className={`rounded-xl border p-4 text-left transition-colors ${
                                            data.is_closed
                                                ? "border-primary bg-primary/5 ring-1 ring-primary"
                                                : "hover:bg-muted/40"
                                        }`}
                                    >
                                        <CalendarOff className="mb-3 size-5" />

                                        <span className="block text-sm font-semibold">
                                            {data.type === "opening"
                                                ? "Gesloten"
                                                : "Geen leveringen"}
                                        </span>

                                        <span className="mt-1 block text-xs text-muted-foreground">
                                            Niet beschikbaar tijdens deze datum
                                            of periode.
                                        </span>
                                    </button>

                                    <button
                                        type="button"
                                        onClick={() =>
                                            setData("is_closed", false)
                                        }
                                        aria-pressed={!data.is_closed}
                                        className={`rounded-xl border p-4 text-left transition-colors ${
                                            !data.is_closed
                                                ? "border-primary bg-primary/5 ring-1 ring-primary"
                                                : "hover:bg-muted/40"
                                        }`}
                                    >
                                        <Clock3 className="mb-3 size-5" />

                                        <span className="block text-sm font-semibold">
                                            Afwijkende uren
                                        </span>

                                        <span className="mt-1 block text-xs text-muted-foreground">
                                            Stel aangepaste tijdsblokken in.
                                        </span>
                                    </button>
                                </div>
                            </div>

                            {!data.is_closed && (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="space-y-2">
                                        <label
                                            htmlFor="start_time"
                                            className="text-sm font-medium"
                                        >
                                            Begintijd
                                        </label>

                                        <input
                                            id="start_time"
                                            type="time"
                                            required
                                            value={data.start_time}
                                            onChange={(event) =>
                                                setData(
                                                    "start_time",
                                                    event.target.value,
                                                )
                                            }
                                            className="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                                        />

                                        {errors.start_time && (
                                            <p className="text-sm text-destructive">
                                                {errors.start_time}
                                            </p>
                                        )}
                                    </div>

                                    <div className="space-y-2">
                                        <label
                                            htmlFor="end_time"
                                            className="text-sm font-medium"
                                        >
                                            Eindtijd
                                        </label>

                                        <input
                                            id="end_time"
                                            type="time"
                                            required
                                            value={data.end_time}
                                            onChange={(event) =>
                                                setData(
                                                    "end_time",
                                                    event.target.value,
                                                )
                                            }
                                            className="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                                        />

                                        {errors.end_time && (
                                            <p className="text-sm text-destructive">
                                                {errors.end_time}
                                            </p>
                                        )}
                                    </div>
                                </div>
                            )}

                            <div className="space-y-2">
                                <label
                                    htmlFor="reason"
                                    className="text-sm font-medium"
                                >
                                    Reden{" "}
                                    <span className="font-normal text-muted-foreground">
                                        (optioneel)
                                    </span>
                                </label>

                                <input
                                    id="reason"
                                    type="text"
                                    maxLength={255}
                                    placeholder="Bijvoorbeeld: Jaarlijkse vakantie"
                                    value={data.reason}
                                    onChange={(event) =>
                                        setData("reason", event.target.value)
                                    }
                                    className="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                                />

                                {errors.reason && (
                                    <p className="text-sm text-destructive">
                                        {errors.reason}
                                    </p>
                                )}
                            </div>

                            <div className="flex flex-wrap justify-end gap-3 border-t pt-5">
                                <button
                                    type="button"
                                    onClick={() => setShowForm(false)}
                                    className="rounded-lg border px-4 py-2 text-sm font-medium hover:bg-muted"
                                >
                                    Annuleren
                                </button>

                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                                >
                                    {processing
                                        ? "Opslaan..."
                                        : "Uitzondering opslaan"}
                                </button>
                            </div>
                        </form>
                    </section>
                )}

                <section className="overflow-hidden rounded-xl border bg-card">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b p-5">
                        <div>
                            <h2 className="text-lg font-semibold">
                                Geplande uitzonderingen
                            </h2>

                            <p className="mt-1 text-sm text-muted-foreground">
                                Toekomstige sluitingsdagen en afwijkende uren.
                            </p>
                        </div>

                        <span className="rounded-full border bg-muted/40 px-3 py-1 text-xs font-medium">
                            {upcomingExceptions.length} gepland
                        </span>
                    </div>

                    {upcomingExceptions.length > 0 ? (
                        <div>{upcomingExceptions.map(renderException)}</div>
                    ) : (
                        <div className="flex flex-col items-center px-5 py-12 text-center">
                            <div className="mb-4 flex size-12 items-center justify-center rounded-xl bg-muted">
                                <CalendarDays className="size-6 text-muted-foreground" />
                            </div>

                            <p className="font-medium">
                                Geen uitzonderingen gepland
                            </p>

                            <p className="mt-1 max-w-sm text-sm text-muted-foreground">
                                Voeg een vakantie, sluitingsdag of afwijkend
                                levervenster toe wanneer je beschikbaarheid
                                verandert.
                            </p>
                        </div>
                    )}
                </section>

                {pastExceptions.length > 0 && (
                    <section className="overflow-hidden rounded-xl border bg-card">
                        <div className="border-b p-5">
                            <h2 className="text-lg font-semibold">
                                Voorbije uitzonderingen
                            </h2>

                            <p className="mt-1 text-sm text-muted-foreground">
                                Eerder geregistreerde afwijkingen.
                            </p>
                        </div>

                        <div className="opacity-75">
                            {pastExceptions.map(renderException)}
                        </div>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
