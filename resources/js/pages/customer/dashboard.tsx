import AppLayout from "@/layouts/app-layout";
import { dashboard as mainDashboard } from "@/routes";
import { Head, Link, router } from "@inertiajs/react";
import type { BreadcrumbItem } from "@/types";
import { X } from "lucide-react";
import { useEffect, useState } from "react";
import { createPortal } from "react-dom";

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: "Mijn overzicht",
        href: mainDashboard().url,
    },
];

const REMINDER_DISMISSED_KEY = "customer-schedule-reminder-dismissed";

type ScheduleReminder = {
    shouldShow: boolean;
    isConfirmed: boolean;
    snoozedUntil: string | null;
};

type Props = {
    scheduleReminder: ScheduleReminder;
};

function ScheduleReminderDialog({
    onClose,
    onRemindLater,
}: {
    onClose: () => void;
    onRemindLater: () => void;
}) {
    return createPortal(
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
            role="presentation"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="schedule-reminder-title"
                aria-describedby="schedule-reminder-description"
                className="relative w-full max-w-lg rounded-xl border bg-card p-6 text-card-foreground shadow-2xl"
            >
                <button
                    type="button"
                    onClick={onClose}
                    aria-label="Sluiten"
                    className="absolute right-4 top-4 rounded-lg p-1.5 text-muted-foreground hover:bg-muted"
                >
                    <X size={18} />
                </button>

                <div className="flex items-center gap-4 pr-5">
                    <img
                        src="/images/assistant/assistant-waving.png"
                        alt=""
                        aria-hidden="true"
                        className="h-32 w-28 shrink-0 object-contain sm:h-40 sm:w-36"
                    />

                    <div className="min-w-0 space-y-2">
                        <h2
                            id="schedule-reminder-title"
                            className="text-xl font-semibold tracking-tight"
                        >
                            Wanneer kunnen we bij jou leveren?
                        </h2>

                        <p
                            id="schedule-reminder-description"
                            className="text-sm leading-relaxed text-muted-foreground"
                        >
                            Vul je openingsuren en gewenste leveringsuren in. Zo
                            kunnen we onze leveringen beter afstemmen op jouw
                            zaak.
                        </p>
                    </div>
                </div>

                <div className="mt-5 space-y-2">
                    <Link
                        href="/customer/weekly-schedule"
                        className="block rounded-lg bg-primary px-4 py-2.5 text-center text-sm font-semibold text-primary-foreground hover:opacity-90"
                    >
                        Gegevens invullen
                    </Link>

                    <button
                        type="button"
                        onClick={onRemindLater}
                        className="w-full rounded-lg px-4 py-2.5 text-sm font-medium text-muted-foreground hover:bg-muted"
                    >
                        Herinner me later
                    </button>
                </div>
            </div>
        </div>,
        document.body,
    );
}

export default function CustomerDashboard({ scheduleReminder }: Props) {
    const [showReminder, setShowReminder] = useState(false);

    useEffect(() => {
        // Na een bevestigde planning mag de herinnering
        // bij een toekomstige nieuwe planning opnieuw werken.
        if (scheduleReminder.isConfirmed) {
            sessionStorage.removeItem(REMINDER_DISMISSED_KEY);
            setShowReminder(false);
            return;
        }

        const dismissedThisSession =
            sessionStorage.getItem(REMINDER_DISMISSED_KEY) === "true";

        setShowReminder(scheduleReminder.shouldShow && !dismissedThisSession);
    }, [scheduleReminder.shouldShow, scheduleReminder.isConfirmed]);

    function closeReminder() {
        sessionStorage.setItem(REMINDER_DISMISSED_KEY, "true");
        setShowReminder(false);
    }

    function remindLater() {
        router.post(
            "/customer/schedule-reminder/snooze",
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setShowReminder(false);
                },
            },
        );
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            {showReminder && (
                <ScheduleReminderDialog
                    onClose={closeReminder}
                    onRemindLater={remindLater}
                />
            )}
            <Head title="Klantenportaal" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Mijn overzicht
                    </h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Welkom bij het bestelplatform van Hoeveverkoop Gille.
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-3">
                    {[
                        {
                            title: "Volgende levering",
                            description: "Nog geen levering gepland",
                        },
                        {
                            title: "Lopende bestellingen",
                            description: "Nog geen bestellingen",
                        },
                        {
                            title: "Bestelde producten",
                            description: "Bekijk binnenkort je besteloverzicht",
                        },
                    ].map((item) => (
                        <div
                            key={item.title}
                            className="rounded-xl border bg-card p-5 shadow-sm"
                        >
                            <h2 className="font-semibold">{item.title}</h2>
                            <p className="mt-3 text-sm text-muted-foreground">
                                {item.description}
                            </p>
                        </div>
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
