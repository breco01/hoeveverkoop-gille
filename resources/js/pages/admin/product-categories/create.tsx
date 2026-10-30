import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Productcategorieën',
        href: '/admin/product-categories',
    },
    {
        title: 'Nieuwe categorie',
        href: '/admin/product-categories/create',
    },
];

export default function ProductCategoryCreate() {
    const { data, setData, post, errors, processing } = useForm({
        name: '',
        description: '',
        sort_order: 0,
        is_active: true,
    });

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        post('/admin/product-categories', {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Nieuwe productcategorie" />

            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                {/* Paginatitel */}
                <div>
                    <Link
                        href="/admin/product-categories"
                        className="text-sm text-muted-foreground hover:underline"
                    >
                        ← Terug naar productcategorieën
                    </Link>

                    <h1 className="mt-4 text-2xl font-semibold">
                        Nieuwe productcategorie
                    </h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Voeg een nieuwe productcategorie toe aan het
                        assortiment van Hoeveverkoop Gille.
                    </p>
                </div>

                <form onSubmit={handleSubmit} className="space-y-6">
                    {/* Algemene gegevens */}
                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Categoriegegevens
                        </h2>

                        <div className="space-y-2">
                            <label
                                htmlFor="name"
                                className="block text-sm font-medium"
                            >
                                Categorienaam
                                <span className="ml-1 text-destructive">*</span>
                            </label>

                            <input
                                id="name"
                                name="name"
                                type="text"
                                value={data.name}
                                onChange={(event) =>
                                    setData('name', event.target.value)
                                }
                                placeholder="Bijvoorbeeld: Aardappelen"
                                maxLength={255}
                                required
                                aria-invalid={Boolean(errors.name)}
                                aria-describedby={
                                    errors.name ? 'name-error' : undefined
                                }
                                className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            />

                            {errors.name && (
                                <p
                                    id="name-error"
                                    className="text-sm text-destructive"
                                >
                                    {errors.name}
                                </p>
                            )}

                            <p className="text-xs text-muted-foreground">
                                De URL-vriendelijke naam wordt automatisch
                                gegenereerd.
                            </p>
                        </div>

                        <div className="space-y-2">
                            <label
                                htmlFor="description"
                                className="block text-sm font-medium"
                            >
                                Beschrijving
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                value={data.description}
                                onChange={(event) =>
                                    setData('description', event.target.value)
                                }
                                rows={4}
                                maxLength={5000}
                                placeholder="Geef een korte beschrijving van deze productcategorie."
                                aria-invalid={Boolean(errors.description)}
                                aria-describedby={
                                    errors.description
                                        ? 'description-error'
                                        : undefined
                                }
                                className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            />

                            {errors.description && (
                                <p
                                    id="description-error"
                                    className="text-sm text-destructive"
                                >
                                    {errors.description}
                                </p>
                            )}

                            <p className="text-xs text-muted-foreground">
                                Optioneel. Gebruik dit veld om de categorie
                                verder te verduidelijken.
                            </p>
                        </div>
                    </section>

                    {/* Weergave-instellingen */}
                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Weergave-instellingen
                        </h2>

                        <div className="space-y-2">
                            <label
                                htmlFor="sort_order"
                                className="block text-sm font-medium"
                            >
                                Weergavevolgorde
                                <span className="ml-1 text-destructive">*</span>
                            </label>

                            <input
                                id="sort_order"
                                name="sort_order"
                                type="number"
                                min={0}
                                step={1}
                                value={data.sort_order}
                                onChange={(event) => {
                                    const value = event.target.value;

                                    setData(
                                        'sort_order',
                                        value === ''
                                            ? 0
                                            : Number(value),
                                    );
                                }}
                                required
                                aria-invalid={Boolean(errors.sort_order)}
                                aria-describedby={
                                    errors.sort_order
                                        ? 'sort-order-error'
                                        : 'sort-order-help'
                                }
                                className="w-full rounded-md border bg-background px-3 py-2 text-sm md:max-w-xs"
                            />

                            {errors.sort_order && (
                                <p
                                    id="sort-order-error"
                                    className="text-sm text-destructive"
                                >
                                    {errors.sort_order}
                                </p>
                            )}

                            <p
                                id="sort-order-help"
                                className="text-xs text-muted-foreground"
                            >
                                Categorieën met een lager nummer worden eerst
                                weergegeven. Bij een gelijke volgorde worden
                                ze alfabetisch gesorteerd.
                            </p>
                        </div>
                    </section>

                    {/* Status */}
                    <section className="rounded-xl border bg-card p-5">
                        <label
                            htmlFor="is_active"
                            className="flex items-center gap-3"
                        >
                            <input
                                id="is_active"
                                name="is_active"
                                type="checkbox"
                                checked={data.is_active}
                                onChange={(event) =>
                                    setData(
                                        'is_active',
                                        event.target.checked,
                                    )
                                }
                                className="size-4"
                            />

                            <span className="text-sm font-medium">
                                Categorie is actief
                            </span>
                        </label>

                        {errors.is_active && (
                            <p className="mt-2 text-sm text-destructive">
                                {errors.is_active}
                            </p>
                        )}

                        <p className="mt-2 text-sm text-muted-foreground">
                            Hiermee bepaal je of deze categorie actief is.
                            De zichtbaarheid voor klanten wordt later
                            gekoppeld aan deze instelling.
                        </p>
                    </section>

                    {/* Actieknoppen */}
                    <div className="flex justify-end gap-3">
                        <Link
                            href="/admin/product-categories"
                            className="rounded-md border px-4 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                        >
                            Annuleren
                        </Link>

                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {processing
                                ? 'Categorie aanmaken...'
                                : 'Categorie aanmaken'}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}