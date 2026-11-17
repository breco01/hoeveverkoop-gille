import AppLayout from "@/layouts/app-layout";
import { Head, Link, useForm } from "@inertiajs/react";
import type { BreadcrumbItem } from "@/types";
import { CalendarDays, CalendarOff, Clock3, Store, Truck } from "lucide-react";

type Customer = {
    id: number;
    company_name: string;
    vat_number: string | null;
    contact_name: string;
    email: string;
    phone: string | null;
    billing_street: string | null;
    billing_number: string | null;
    billing_postal_code: string | null;
    billing_city: string | null;
    billing_country: string;
    delivery_street: string | null;
    delivery_number: string | null;
    delivery_postal_code: string | null;
    delivery_city: string | null;
    delivery_country: string;
    delivery_instructions: string | null;
    is_active: boolean;
};

type WeeklySchedule = {
    id: number;
    day_of_week: number;
    type: "opening" | "delivery";
    start_time: string;
    end_time: string;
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
    weeklySchedules: WeeklySchedule[];
    scheduleExceptions: ScheduleException[];
};

const fields = [
    { name: "company_name", label: "Bedrijfsnaam", required: true },
    { name: "vat_number", label: "BTW-nummer" },
    { name: "contact_name", label: "Contactpersoon", required: true },
    { name: "email", label: "E-mailadres", type: "email", required: true },
    { name: "phone", label: "Telefoonnummer", type: "tel" },
] as const;

const addressFields = [
    { suffix: "street", label: "Straat" },
    { suffix: "number", label: "Huisnummer / bus" },
    { suffix: "postal_code", label: "Postcode" },
    { suffix: "city", label: "Gemeente" },
    { suffix: "country", label: "Landcode", required: true },
] as const;

const weekDays = [
    { id: 1, name: "Maandag", short: "Ma" },
    { id: 2, name: "Dinsdag", short: "Di" },
    { id: 3, name: "Woensdag", short: "Wo" },
    { id: 4, name: "Donderdag", short: "Do" },
    { id: 5, name: "Vrijdag", short: "Vr" },
    { id: 6, name: "Zaterdag", short: "Za" },
    { id: 7, name: "Zondag", short: "Zo" },
];

function formatScheduleTime(value: string): string {
    return value.slice(0, 5);
}

function formatScheduleIntervals(schedules: WeeklySchedule[]): string {
    if (schedules.length === 0) {
        return "Niet ingesteld";
    }

    return [...schedules]
        .sort((a, b) => a.start_time.localeCompare(b.start_time))
        .map(
            (schedule) =>
                `${formatScheduleTime(schedule.start_time)} – ${formatScheduleTime(schedule.end_time)}`,
        )
        .join(", ");
}

function formatExceptionDate(value: string): string {
    const date = value.slice(0, 10);
    const [year, month, day] = date.split("-");

    return `${day}/${month}/${year}`;
}

export default function CustomerEdit({
    customer,
    weeklySchedules = [],
    scheduleExceptions = [],
}: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: "Klantenbeheer",
            href: "/admin/customers",
        },
        {
            title: customer.company_name,
            href: `/admin/customers/${customer.id}/edit`,
        },
    ];

    const { data, setData, put, errors, processing } = useForm({
        company_name: customer.company_name,
        vat_number: customer.vat_number ?? "",
        contact_name: customer.contact_name,
        email: customer.email,
        phone: customer.phone ?? "",
        billing_street: customer.billing_street ?? "",
        billing_number: customer.billing_number ?? "",
        billing_postal_code: customer.billing_postal_code ?? "",
        billing_city: customer.billing_city ?? "",
        billing_country: customer.billing_country,
        delivery_street: customer.delivery_street ?? "",
        delivery_number: customer.delivery_number ?? "",
        delivery_postal_code: customer.delivery_postal_code ?? "",
        delivery_city: customer.delivery_city ?? "",
        delivery_country: customer.delivery_country,
        delivery_instructions: customer.delivery_instructions ?? "",
        is_active: customer.is_active,
    });

    type FormData = typeof data;
    type TextField = Exclude<keyof FormData, "is_active">;

    const scheduleByDay = weekDays.map((day) => ({
        ...day,
        opening: weeklySchedules.filter(
            (schedule) =>
                schedule.day_of_week === day.id && schedule.type === "opening",
        ),
        delivery: weeklySchedules.filter(
            (schedule) =>
                schedule.day_of_week === day.id && schedule.type === "delivery",
        ),
    }));

    const configuredDays = scheduleByDay.filter(
        (day) => day.opening.length > 0 || day.delivery.length > 0,
    ).length;

    const sortedExceptions = [...scheduleExceptions].sort((a, b) => {
        const dateOrder = a.date.localeCompare(b.date);

        return dateOrder !== 0 ? dateOrder : a.type.localeCompare(b.type);
    });

    function renderField(
        name: TextField,
        label: string,
        required = false,
        type = "text",
    ) {
        return (
            <div key={name} className="space-y-2">
                <label htmlFor={name} className="block text-sm font-medium">
                    {label}
                    {required && (
                        <span className="ml-1 text-destructive">*</span>
                    )}
                </label>

                <input
                    id={name}
                    name={name}
                    type={type}
                    required={required}
                    value={data[name]}
                    onChange={(event) => setData(name, event.target.value)}
                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                />

                {errors[name] && (
                    <p className="text-sm text-destructive">{errors[name]}</p>
                )}
            </div>
        );
    }

    function renderAddress(prefix: "billing" | "delivery") {
        return (
            <div className="grid gap-4 md:grid-cols-2">
                {addressFields.map((field) => {
                    const name = `${prefix}_${field.suffix}` as TextField;

                    return renderField(
                        name,
                        field.label,
                        "required" in field ? field.required : false,
                    );
                })}
            </div>
        );
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Klant bewerken - ${customer.company_name}`} />

            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <div>
                    <Link
                        href="/admin/customers"
                        className="text-sm text-muted-foreground hover:underline"
                    >
                        ← Terug naar klantenbeheer
                    </Link>

                    <h1 className="mt-4 text-2xl font-semibold">
                        Klant bewerken
                    </h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Gegevens van {customer.company_name} raadplegen en
                        aanpassen.
                    </p>
                </div>

                <form
                    onSubmit={(event) => {
                        event.preventDefault();

                        put(`/admin/customers/${customer.id}`, {
                            preserveScroll: true,
                        });
                    }}
                    className="space-y-6"
                >
                    {/* Bedrijfsgegevens */}
                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Bedrijfsgegevens
                        </h2>

                        <div className="grid gap-4 md:grid-cols-2">
                            {fields.map((field) =>
                                renderField(
                                    field.name,
                                    field.label,
                                    "required" in field
                                        ? field.required
                                        : false,
                                    "type" in field ? field.type : "text",
                                ),
                            )}
                        </div>
                    </section>

                    {/* Facturatieadres */}
                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Facturatieadres
                        </h2>

                        {renderAddress("billing")}
                    </section>

                    {/* Leveradres */}
                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">Leveradres</h2>

                        {renderAddress("delivery")}

                        <div className="space-y-2">
                            <label
                                htmlFor="delivery_instructions"
                                className="block text-sm font-medium"
                            >
                                Leverinstructies
                            </label>

                            <textarea
                                id="delivery_instructions"
                                rows={3}
                                value={data.delivery_instructions}
                                onChange={(event) =>
                                    setData(
                                        "delivery_instructions",
                                        event.target.value,
                                    )
                                }
                                className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            />

                            {errors.delivery_instructions && (
                                <p className="text-sm text-destructive">
                                    {errors.delivery_instructions}
                                </p>
                            )}
                        </div>
                    </section>

                    {/* Openingsuren en levervensters */}
                    <section className="overflow-hidden rounded-xl border bg-card">
                        <div className="flex flex-wrap items-start justify-between gap-3 border-b p-5">
                            <div className="flex items-start gap-3">
                                <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                                    <CalendarDays className="size-5" />
                                </div>

                                <div>
                                    <h2 className="text-lg font-semibold">
                                        Openingsuren & levervensters
                                    </h2>

                                    <p className="mt-1 text-sm text-muted-foreground">
                                        Wekelijkse beschikbaarheid voor
                                        leveringen.
                                    </p>
                                </div>
                            </div>

                            <span className="rounded-full border bg-muted/40 px-3 py-1 text-xs font-medium">
                                {configuredDays} van 7 dagen ingesteld
                            </span>
                        </div>

                        {weeklySchedules.length === 0 && (
                            <div className="border-b bg-muted/20 px-5 py-4">
                                <div className="flex items-start gap-3">
                                    <Clock3 className="mt-0.5 size-4 shrink-0 text-muted-foreground" />

                                    <div>
                                        <p className="text-sm font-medium">
                                            Nog geen weekplanning ingevuld
                                        </p>

                                        <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                                            Deze klant heeft nog geen
                                            openingsuren of levervensters
                                            opgegeven.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        )}

                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[550px] text-left text-sm">
                                <thead className="bg-muted/40">
                                    <tr className="border-b">
                                        <th
                                            scope="col"
                                            className="px-5 py-3 font-medium"
                                        >
                                            Dag
                                        </th>

                                        <th
                                            scope="col"
                                            className="px-5 py-3 font-medium"
                                        >
                                            <span className="inline-flex items-center gap-2">
                                                <Store className="size-4 text-muted-foreground" />
                                                Openingsuren
                                            </span>
                                        </th>

                                        <th
                                            scope="col"
                                            className="px-5 py-3 font-medium"
                                        >
                                            <span className="inline-flex items-center gap-2">
                                                <Truck className="size-4 text-muted-foreground" />
                                                Levervensters
                                            </span>
                                        </th>
                                    </tr>
                                </thead>

                                <tbody className="divide-y">
                                    {scheduleByDay.map((day) => {
                                        const hasOpening =
                                            day.opening.length > 0;

                                        const hasDelivery =
                                            day.delivery.length > 0;

                                        return (
                                            <tr
                                                key={day.id}
                                                className="transition-colors hover:bg-muted/20"
                                            >
                                                <th
                                                    scope="row"
                                                    className="px-5 py-3 font-medium"
                                                >
                                                    {day.name}
                                                </th>

                                                <td className="px-5 py-3">
                                                    <span
                                                        className={
                                                            hasOpening
                                                                ? "text-foreground"
                                                                : "text-muted-foreground"
                                                        }
                                                    >
                                                        {formatScheduleIntervals(
                                                            day.opening,
                                                        )}
                                                    </span>
                                                </td>

                                                <td className="px-5 py-3">
                                                    <span
                                                        className={
                                                            hasDelivery
                                                                ? "text-foreground"
                                                                : "text-muted-foreground"
                                                        }
                                                    >
                                                        {formatScheduleIntervals(
                                                            day.delivery,
                                                        )}
                                                    </span>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>

                        <div className="border-t bg-muted/20 px-5 py-3">
                            <p className="text-xs leading-relaxed text-muted-foreground">
                                Deze gegevens worden door de zakelijke klant
                                beheerd. Niet-ingestelde uren betekenen niet
                                automatisch dat de klant gesloten is of geen
                                leveringen accepteert.
                            </p>
                        </div>
                    </section>

                    {/* Vakanties en uitzonderlijke beschikbaarheid */}
                    <section className="overflow-hidden rounded-xl border bg-card">
                        <div className="flex flex-wrap items-start justify-between gap-3 border-b p-5">
                            <div className="flex items-start gap-3">
                                <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                                    <CalendarOff className="size-5" />
                                </div>

                                <div>
                                    <h2 className="text-lg font-semibold">
                                        Vakanties & uitzonderingen
                                    </h2>

                                    <p className="mt-1 text-sm text-muted-foreground">
                                        Afwijkende openingsuren, sluitingsdagen
                                        en levervensters.
                                    </p>
                                </div>
                            </div>

                            <span className="rounded-full border bg-muted/40 px-3 py-1 text-xs font-medium">
                                {sortedExceptions.length}{" "}
                                {sortedExceptions.length === 1
                                    ? "uitzondering"
                                    : "uitzonderingen"}
                            </span>
                        </div>

                        {sortedExceptions.length === 0 ? (
                            <div className="flex items-start gap-3 px-5 py-6">
                                <Clock3 className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                <div>
                                    <p className="text-sm font-medium">
                                        Geen uitzonderingen geregistreerd
                                    </p>
                                    <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                                        Deze klant heeft nog geen vakanties,
                                        sluitingsdagen of afwijkende uren
                                        opgegeven.
                                    </p>
                                </div>
                            </div>
                        ) : (
                            <div className="divide-y">
                                {sortedExceptions.map((exception) => {
                                    const isOpening =
                                        exception.type === "opening";

                                    return (
                                        <div
                                            key={exception.id}
                                            className="flex flex-wrap items-start gap-3 px-5 py-4"
                                        >
                                            <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                                                {exception.is_closed ? (
                                                    <CalendarOff className="size-4 text-muted-foreground" />
                                                ) : isOpening ? (
                                                    <Store className="size-4 text-muted-foreground" />
                                                ) : (
                                                    <Truck className="size-4 text-muted-foreground" />
                                                )}
                                            </div>

                                            <div className="min-w-0 flex-1">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="text-sm font-semibold">
                                                        {formatExceptionDate(
                                                            exception.date,
                                                        )}
                                                    </span>
                                                    <span className="rounded-full border px-2 py-0.5 text-xs text-muted-foreground">
                                                        {isOpening
                                                            ? "Openingsuren"
                                                            : "Leveringen"}
                                                    </span>
                                                </div>

                                                <p className="mt-1 text-sm">
                                                    {exception.is_closed
                                                        ? isOpening
                                                            ? "Uitzonderlijk gesloten"
                                                            : "Geen leveringen mogelijk"
                                                        : exception.start_time &&
                                                            exception.end_time
                                                          ? `${formatScheduleTime(exception.start_time)} – ${formatScheduleTime(exception.end_time)}`
                                                          : "Afwijkende uren niet ingesteld"}
                                                </p>

                                                {exception.reason && (
                                                    <p className="mt-1 text-xs text-muted-foreground">
                                                        {exception.reason}
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        <div className="border-t bg-muted/20 px-5 py-3">
                            <p className="text-xs leading-relaxed text-muted-foreground">
                                Deze uitzonderingen worden door de zakelijke
                                klant beheerd. Een sluiting voor openingsuren
                                betekent niet automatisch dat leveringen ook
                                gesloten zijn.
                            </p>
                        </div>
                    </section>

                    {/* Status */}
                    <section className="rounded-xl border bg-card p-5">
                        <label className="flex items-center gap-3">
                            <input
                                type="checkbox"
                                checked={data.is_active}
                                onChange={(event) =>
                                    setData("is_active", event.target.checked)
                                }
                                className="size-4"
                            />

                            <span className="text-sm font-medium">
                                Klant is actief
                            </span>
                        </label>

                        <p className="mt-2 text-sm text-muted-foreground">
                            Inactieve klanten mogen geen nieuwe bestellingen
                            plaatsen.
                        </p>
                    </section>

                    {/* Acties */}
                    <div className="flex justify-end gap-3">
                        <Link
                            href="/admin/customers"
                            className="rounded-md border px-4 py-2 text-sm font-medium"
                        >
                            Annuleren
                        </Link>

                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        >
                            {processing ? "Opslaan..." : "Wijzigingen opslaan"}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
