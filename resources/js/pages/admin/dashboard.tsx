import AppLayout from '@/layouts/app-layout';
import { dashboard as mainDashboard } from '@/routes';
import { Head } from '@inertiajs/react';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Beheer',
        href: mainDashboard().url,
    },
];

export default function AdminDashboard() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Beheerdersdashboard" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Beheerdersdashboard
                    </h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Beheer de bestellingen, klanten en leveringen
                        van Hoeveverkoop Gille.
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-3">
                    {[
                        {
                            title: 'Nieuwe bestellingen',
                            value: '—',
                            description: 'Wachten op verwerking',
                        },
                        {
                            title: 'Geplande leveringen',
                            value: '—',
                            description: 'Overzicht van levermomenten',
                        },
                        {
                            title: 'Actieve klanten',
                            value: '—',
                            description: 'Zakelijke klanten',
                        },
                    ].map((item) => (
                        <div
                            key={item.title}
                            className="rounded-xl border bg-card p-5 shadow-sm"
                        >
                            <p className="text-sm font-medium text-muted-foreground">
                                {item.title}
                            </p>

                            <p className="mt-3 text-3xl font-semibold">
                                {item.value}
                            </p>

                            <p className="mt-2 text-xs text-muted-foreground">
                                {item.description}
                            </p>
                        </div>
                    ))}
                </div>

                <div className="rounded-xl border bg-card p-6">
                    <h2 className="text-lg font-semibold">
                        Welkom bij Hoeveverkoop Gille
                    </h2>

                    <p className="mt-2 text-sm text-muted-foreground">
                        Vanuit dit portaal zal je binnenkort
                        bestellingen, producten, klanten en
                        leveringen kunnen beheren.
                    </p>
                </div>
            </div>
        </AppLayout>
    );
}
