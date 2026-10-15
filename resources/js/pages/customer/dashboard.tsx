import AppLayout from '@/layouts/app-layout';
import { dashboard as mainDashboard } from '@/routes';
import { Head } from '@inertiajs/react';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Mijn overzicht',
        href: mainDashboard().url,
    },
];

export default function CustomerDashboard() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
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
                            title: 'Volgende levering',
                            description: 'Nog geen levering gepland',
                        },
                        {
                            title: 'Lopende bestellingen',
                            description: 'Nog geen bestellingen',
                        },
                        {
                            title: 'Bestelde producten',
                            description: 'Bekijk binnenkort je besteloverzicht',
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
