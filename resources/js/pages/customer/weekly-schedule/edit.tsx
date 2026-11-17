import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, useForm } from "@inertiajs/react";
import {
    CalendarDays,
    CalendarOff,
    Check,
    ChevronLeft,
    ChevronRight,
    Clock3,
    Copy,
    Plus,
    Store,
    Trash2,
    Truck,
} from "lucide-react";
import { useMemo, useState } from "react";
import type { FormEvent } from "react";

type ScheduleType = "opening" | "delivery";

type Schedule = {
    id: number;
    day_of_week: number;
    type: ScheduleType;
    start_time: string;
    end_time: string;
};

type ScheduleInput = {
    day_of_week: number;
    type: ScheduleType;
    start_time: string;
    end_time: string;
};

type Props = {
    customer: {
        id: number;
        company_name: string;
    };
    schedules: Schedule[];
};

type FormValues = {
    schedules: ScheduleInput[];
};

const DAYS = [
    { id: 1, short: "Ma", name: "Maandag" },
    { id: 2, short: "Di", name: "Dinsdag" },
    { id: 3, short: "Wo", name: "Woensdag" },
    { id: 4, short: "Do", name: "Donderdag" },
    { id: 5, short: "Vr", name: "Vrijdag" },
    { id: 6, short: "Za", name: "Zaterdag" },
    { id: 7, short: "Zo", name: "Zondag" },
];

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Dashboard", href: "/customer" },
    {
        title: "Openingsuren en levervensters",
        href: "/customer/weekly-schedule",
    },
];

function formatTime(value: string): string {
    return value.slice(0, 5);
}

function formatIntervals(items: ScheduleInput[]): string {
    if (items.length === 0) {
        return "Niet ingesteld";
    }

    return [...items]
        .sort((a, b) => a.start_time.localeCompare(b.start_time))
        .map((item) => `${item.start_time} – ${item.end_time}`)
        .join(", ");
}

function getDefaultEnd(start: string): string {
    const [hour, minute] = start.split(":").map(Number);
    const endHour = Math.min(hour + 2, 23);

    return `${String(endHour).padStart(2, "0")}:${String(minute).padStart(2, "0")}`;
}

export default function Edit({ customer, schedules }: Props) {
    const [selectedDay, setSelectedDay] = useState(1);
    const [showCopyOptions, setShowCopyOptions] = useState(false);
    const [copyTargets, setCopyTargets] = useState<number[]>([2, 3, 4, 5]);

    const {
        data,
        setData,
        put,
        processing,
        errors,
        isDirty,
        recentlySuccessful,
    } = useForm<FormValues>({
        schedules: schedules.map((schedule) => ({
            day_of_week: schedule.day_of_week,
            type: schedule.type,
            start_time: formatTime(schedule.start_time),
            end_time: formatTime(schedule.end_time),
        })),
    });

    const currentDay = DAYS.find((day) => day.id === selectedDay)!;

    const grouped = useMemo(() => {
        return DAYS.map((day) => ({
            ...day,
            opening: data.schedules.filter(
                (item) =>
                    item.day_of_week === day.id && item.type === "opening",
            ),
            delivery: data.schedules.filter(
                (item) =>
                    item.day_of_week === day.id && item.type === "delivery",
            ),
        }));
    }, [data.schedules]);

    const currentSchedules = (type: ScheduleType) => {
        return data.schedules
            .map((item, index) => ({ ...item, index }))
            .filter(
                (item) =>
                    item.day_of_week === selectedDay && item.type === type,
            )
            .sort((a, b) => a.start_time.localeCompare(b.start_time));
    };

    const updateInterval = (
        index: number,
        field: "start_time" | "end_time",
        value: string,
    ) => {
        setData(
            "schedules",
            data.schedules.map((item, i) =>
                i === index ? { ...item, [field]: value } : item,
            ),
        );
    };

    const addInterval = (type: ScheduleType) => {
        const existing = currentSchedules(type);

        const lastEnd =
            existing.length > 0
                ? existing[existing.length - 1].end_time
                : type === "opening"
                  ? "08:00"
                  : "06:00";

        const start = lastEnd < "23:00" ? lastEnd : "08:00";

        setData("schedules", [
            ...data.schedules,
            {
                day_of_week: selectedDay,
                type,
                start_time: start,
                end_time: getDefaultEnd(start),
            },
        ]);
    };

    const removeInterval = (index: number) => {
        setData(
            "schedules",
            data.schedules.filter((_, i) => i !== index),
        );
    };

    const clearIntervals = (type: ScheduleType) => {
        setData(
            "schedules",
            data.schedules.filter(
                (item) =>
                    !(item.day_of_week === selectedDay && item.type === type),
            ),
        );
    };

    const copyToDays = () => {
        const source = data.schedules.filter(
            (item) => item.day_of_week === selectedDay,
        );

        const retained = data.schedules.filter(
            (item) => !copyTargets.includes(item.day_of_week),
        );

        const copies = copyTargets.flatMap((day) =>
            source.map((item) => ({
                ...item,
                day_of_week: day,
            })),
        );

        setData("schedules", [...retained, ...copies]);
        setShowCopyOptions(false);
    };

    const toggleCopyTarget = (day: number) => {
        setCopyTargets((previous) =>
            previous.includes(day)
                ? previous.filter((value) => value !== day)
                : [...previous, day],
        );
    };

    const changeDay = (direction: -1 | 1) => {
        setSelectedDay((previous) =>
            Math.max(1, Math.min(7, previous + direction)),
        );
        setShowCopyOptions(false);
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        put("/customer/weekly-schedule", {
            preserveScroll: true,
        });
    };

    const fieldErrors = errors as Record<string, string | undefined>;

    const renderIntervals = (type: ScheduleType) => {
        const items = currentSchedules(type);

        return (
            <div className="space-y-3">
                {items.length === 0 ? (
                    <div className="rounded-lg border border-dashed bg-muted/20 px-4 py-6 text-center">
                        <Clock3 className="mx-auto mb-2 size-5 text-muted-foreground/60" />

                        <p className="text-sm font-medium">
                            Geen tijdsblokken ingesteld
                        </p>

                        <p className="mt-1 text-xs text-muted-foreground">
                            Voeg een tijdsblok toe om je beschikbaarheid op te
                            geven.
                        </p>
                    </div>
                ) : (
                    items.map((item) => (
                        <div
                            key={item.index}
                            className="rounded-lg border bg-background p-3"
                        >
                            <div className="flex items-end gap-2">
                                <div className="min-w-0 flex-1 space-y-1.5">
                                    <label className="text-xs font-medium text-muted-foreground">
                                        Van
                                    </label>

                                    <input
                                        type="time"
                                        required
                                        value={item.start_time}
                                        onChange={(event) =>
                                            updateInterval(
                                                item.index,
                                                "start_time",
                                                event.target.value,
                                            )
                                        }
                                        className="h-10 w-full rounded-md border border-input bg-background px-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>

                                <span className="pb-3 text-muted-foreground">
                                    –
                                </span>

                                <div className="min-w-0 flex-1 space-y-1.5">
                                    <label className="text-xs font-medium text-muted-foreground">
                                        Tot
                                    </label>

                                    <input
                                        type="time"
                                        required
                                        value={item.end_time}
                                        onChange={(event) =>
                                            updateInterval(
                                                item.index,
                                                "end_time",
                                                event.target.value,
                                            )
                                        }
                                        className="h-10 w-full rounded-md border border-input bg-background px-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>

                                <button
                                    type="button"
                                    onClick={() => removeInterval(item.index)}
                                    aria-label="Tijdsblok verwijderen"
                                    title="Tijdsblok verwijderen"
                                    className="flex size-10 shrink-0 items-center justify-center rounded-md border text-muted-foreground transition-colors hover:border-destructive/40 hover:bg-destructive/10 hover:text-destructive"
                                >
                                    <Trash2 className="size-4" />
                                </button>
                            </div>

                            {fieldErrors[
                                `schedules.${item.index}.start_time`
                            ] && (
                                <p className="mt-2 text-xs text-destructive">
                                    {
                                        fieldErrors[
                                            `schedules.${item.index}.start_time`
                                        ]
                                    }
                                </p>
                            )}

                            {fieldErrors[
                                `schedules.${item.index}.end_time`
                            ] && (
                                <p className="mt-2 text-xs text-destructive">
                                    {
                                        fieldErrors[
                                            `schedules.${item.index}.end_time`
                                        ]
                                    }
                                </p>
                            )}
                        </div>
                    ))
                )}

                <div className="flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        onClick={() => addInterval(type)}
                        className="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium transition-colors hover:bg-accent"
                    >
                        <Plus className="size-3.5" />
                        Tijdsblok toevoegen
                    </button>

                    {items.length > 0 && (
                        <button
                            type="button"
                            onClick={() => clearIntervals(type)}
                            className="text-xs text-muted-foreground transition-colors hover:text-destructive"
                        >
                            Alles verwijderen
                        </button>
                    )}
                </div>
            </div>
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Openingsuren en levervensters" />

            <form onSubmit={submit} className="flex min-h-full flex-1 flex-col">
                <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 pb-28 md:p-6 md:pb-28">
                    {/* Header */}
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                Openingsuren & leveringen
                            </h1>

                            <p className="mt-1 text-sm text-muted-foreground">
                                Beheer de wekelijkse beschikbaarheid van{" "}
                                <span className="font-medium text-foreground">
                                    {customer.company_name}
                                </span>
                                .
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="flex items-center gap-2 rounded-lg border bg-card px-3 py-2 text-xs text-muted-foreground">
                                <CalendarDays className="size-4" />
                                Wekelijks terugkerend
                            </div>

                            <Link
                                href="/customer/schedule-exceptions"
                                onClick={(event) => {
                                    if (
                                        isDirty &&
                                        !window.confirm(
                                            "Je hebt niet-opgeslagen wijzigingen. Wil je deze pagina verlaten?",
                                        )
                                    ) {
                                        event.preventDefault();
                                    }
                                }}
                                className="inline-flex items-center gap-2 rounded-lg border bg-card px-3 py-2 text-xs font-medium transition-colors hover:bg-accent"
                            >
                                <CalendarOff className="size-4" />
                                Vakanties & uitzonderingen
                            </Link>
                        </div>
                    </div>

                    {/* Weekoverzicht */}
                    <section className="overflow-hidden rounded-xl border bg-card">
                        <div className="border-b px-4 py-4 md:px-5">
                            <h2 className="text-sm font-semibold">
                                Jouw week in één oogopslag
                            </h2>

                            <p className="mt-1 text-xs text-muted-foreground">
                                Selecteer een dag om de uren aan te passen.
                            </p>
                        </div>

                        <div className="grid grid-cols-7 gap-1.5 p-3 sm:gap-2 sm:p-4">
                            {grouped.map((day) => {
                                const selected = selectedDay === day.id;

                                const configured =
                                    day.opening.length > 0 ||
                                    day.delivery.length > 0;

                                return (
                                    <button
                                        key={day.id}
                                        type="button"
                                        onClick={() => {
                                            setSelectedDay(day.id);
                                            setShowCopyOptions(false);
                                        }}
                                        aria-pressed={selected}
                                        className={`flex min-w-0 flex-col items-center gap-2 rounded-lg border px-1 py-3 text-center transition-colors ${
                                            selected
                                                ? "border-primary bg-primary/10 text-foreground ring-1 ring-primary"
                                                : "bg-background hover:bg-accent"
                                        }`}
                                    >
                                        <span className="text-xs font-semibold">
                                            {day.short}
                                        </span>

                                        <span
                                            className={`flex size-6 items-center justify-center rounded-full ${
                                                configured
                                                    ? "bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                                                    : "bg-muted text-muted-foreground"
                                            }`}
                                        >
                                            {configured ? (
                                                <Check className="size-3.5" />
                                            ) : (
                                                <span className="text-xs">
                                                    –
                                                </span>
                                            )}
                                        </span>

                                        <span className="hidden text-[10px] text-muted-foreground sm:block">
                                            {configured ? "Ingesteld" : "Leeg"}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </section>

                    {/* Geselecteerde dag */}
                    <section className="overflow-hidden rounded-xl border bg-card">
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-4 md:px-5">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    {currentDay.name}
                                </h2>

                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    Pas de uren voor deze dag aan.
                                </p>
                            </div>

                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() => changeDay(-1)}
                                    disabled={selectedDay === 1}
                                    aria-label="Vorige dag"
                                    className="flex size-9 items-center justify-center rounded-md border transition-colors hover:bg-accent disabled:opacity-30"
                                >
                                    <ChevronLeft className="size-4" />
                                </button>

                                <button
                                    type="button"
                                    onClick={() => changeDay(1)}
                                    disabled={selectedDay === 7}
                                    aria-label="Volgende dag"
                                    className="flex size-9 items-center justify-center rounded-md border transition-colors hover:bg-accent disabled:opacity-30"
                                >
                                    <ChevronRight className="size-4" />
                                </button>
                            </div>
                        </div>

                        <div className="grid gap-0 md:grid-cols-2">
                            {/* Openingsuren */}
                            <div className="border-b p-4 md:border-r md:border-b-0 md:p-5">
                                <div className="mb-5 flex items-start gap-3">
                                    <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                                        <Store className="size-5" />
                                    </div>

                                    <div>
                                        <h3 className="text-sm font-semibold">
                                            Openingsuren
                                        </h3>

                                        <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                                            Wanneer is je zaak geopend?
                                        </p>
                                    </div>
                                </div>

                                {renderIntervals("opening")}
                            </div>

                            {/* Levervensters */}
                            <div className="p-4 md:p-5">
                                <div className="mb-5 flex items-start gap-3">
                                    <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted">
                                        <Truck className="size-5" />
                                    </div>

                                    <div>
                                        <h3 className="text-sm font-semibold">
                                            Levervensters
                                        </h3>

                                        <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                                            Wanneer mogen we leveren? Dit mag
                                            ook buiten je openingsuren zijn.
                                        </p>
                                    </div>
                                </div>

                                {renderIntervals("delivery")}
                            </div>
                        </div>

                        {/* Kopieerfunctie */}
                        <div className="border-t bg-muted/20 p-4 md:px-5">
                            {!showCopyOptions ? (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setCopyTargets(
                                            DAYS.filter(
                                                (day) =>
                                                    day.id !== selectedDay &&
                                                    day.id <= 5,
                                            ).map((day) => day.id),
                                        );
                                        setShowCopyOptions(true);
                                    }}
                                    className="inline-flex items-center gap-2 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
                                >
                                    <Copy className="size-4" />
                                    Deze dag kopiëren naar andere dagen
                                </button>
                            ) : (
                                <div className="space-y-3">
                                    <p className="text-sm font-medium">
                                        Kopieer {currentDay.name.toLowerCase()}{" "}
                                        naar:
                                    </p>

                                    <div className="flex flex-wrap gap-2">
                                        {DAYS.filter(
                                            (day) => day.id !== selectedDay,
                                        ).map((day) => (
                                            <label
                                                key={day.id}
                                                className={`flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-xs ${
                                                    copyTargets.includes(day.id)
                                                        ? "border-primary bg-primary/10"
                                                        : "bg-background"
                                                }`}
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={copyTargets.includes(
                                                        day.id,
                                                    )}
                                                    onChange={() =>
                                                        toggleCopyTarget(day.id)
                                                    }
                                                    className="accent-primary"
                                                />

                                                {day.name}
                                            </label>
                                        ))}
                                    </div>

                                    <p className="text-xs text-muted-foreground">
                                        Bestaande uren op de geselecteerde dagen
                                        worden vervangen.
                                    </p>

                                    <div className="flex gap-2">
                                        <button
                                            type="button"
                                            onClick={copyToDays}
                                            disabled={copyTargets.length === 0}
                                            className="rounded-md bg-primary px-3 py-2 text-xs font-medium text-primary-foreground disabled:opacity-50"
                                        >
                                            Kopiëren
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() =>
                                                setShowCopyOptions(false)
                                            }
                                            className="rounded-md border px-3 py-2 text-xs font-medium hover:bg-accent"
                                        >
                                            Annuleren
                                        </button>
                                    </div>
                                </div>
                            )}
                        </div>
                    </section>

                    {/* Compact weekoverzicht */}
                    <section className="overflow-hidden rounded-xl border bg-card">
                        <div className="border-b px-4 py-4 md:px-5">
                            <h2 className="text-sm font-semibold">
                                Volledige weekplanning
                            </h2>

                            <p className="mt-1 text-xs text-muted-foreground">
                                Een samenvatting van alle ingestelde uren.
                            </p>
                        </div>

                        <div className="divide-y">
                            {grouped.map((day) => (
                                <button
                                    key={day.id}
                                    type="button"
                                    onClick={() => {
                                        setSelectedDay(day.id);
                                        setShowCopyOptions(false);
                                    }}
                                    className={`grid w-full gap-2 px-4 py-3 text-left transition-colors hover:bg-accent/50 md:grid-cols-[120px_1fr_1fr] md:items-center md:gap-4 md:px-5 ${
                                        selectedDay === day.id
                                            ? "bg-muted/40"
                                            : ""
                                    }`}
                                >
                                    <span className="text-sm font-medium">
                                        {day.name}
                                    </span>

                                    <span className="flex min-w-0 items-center gap-2 text-xs text-muted-foreground">
                                        <Store className="size-3.5 shrink-0" />
                                        <span className="break-words">
                                            {formatIntervals(day.opening)}
                                        </span>
                                    </span>

                                    <span className="flex min-w-0 items-center gap-2 text-xs text-muted-foreground">
                                        <Truck className="size-3.5 shrink-0" />
                                        <span className="break-words">
                                            {formatIntervals(day.delivery)}
                                        </span>
                                    </span>
                                </button>
                            ))}
                        </div>
                    </section>

                    {errors.schedules && (
                        <p className="text-sm text-destructive">
                            {errors.schedules}
                        </p>
                    )}
                </div>

                {/* Vaste opslagbalk */}
                <div className="sticky bottom-0 z-20 border-t bg-background/95 px-4 py-3 backdrop-blur md:px-6">
                    <div className="mx-auto flex w-full max-w-5xl flex-wrap items-center justify-between gap-3">
                        <div className="text-xs text-muted-foreground">
                            {recentlySuccessful ? (
                                <span className="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400">
                                    <Check className="size-4" />
                                    Wijzigingen opgeslagen
                                </span>
                            ) : isDirty ? (
                                <span>
                                    Je hebt niet-opgeslagen wijzigingen.
                                </span>
                            ) : (
                                <span>Je weekplanning is bijgewerkt.</span>
                            )}
                        </div>

                        <div className="flex items-center gap-2">
                            <Link
                                href="/customer"
                                className="inline-flex h-10 items-center rounded-md border px-4 text-sm font-medium transition-colors hover:bg-accent"
                            >
                                Terug
                            </Link>

                            <button
                                type="submit"
                                disabled={processing || !isDirty}
                                className="inline-flex h-10 items-center gap-2 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Check className="size-4" />

                                {processing
                                    ? "Opslaan..."
                                    : "Wijzigingen opslaan"}
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </AppLayout>
    );
}
