import AppLayout from '@/layouts/app-layout';
import { dashboard as mainDashboard } from '@/routes';
import { Head } from '@inertiajs/react';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Mijn leveringen',
        href: mainDashboard().url,
    },
];

export default function DriverDashboard() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Chauffeursportaal" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Mijn leveringen
                    </h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Raadpleeg je leveringen, laadlijsten en routes.
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-3">
                    {[
                        {
                            title: 'Leveringen vandaag',
                            description: 'Nog geen leveringen gepland',
                        },
                        {
                            title: 'Volgende stop',
                            description: 'Geen actieve route',
                        },
                        {
                            title: 'Laadlijst',
                            description: 'Nog geen laadlijst beschikbaar',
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
