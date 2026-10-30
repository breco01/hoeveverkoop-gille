import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';

type ProductCategory = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    sort_order: number;
    is_active: boolean;
    products_count: number;
};

type PaginatedCategories = {
    data: ProductCategory[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    from: number | null;
    to: number | null;
};

type Props = {
    categories: PaginatedCategories;
    filters: {
        search: string;
    };
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Productcategorieën',
        href: '/admin/product-categories',
    },
];

export default function Index({ categories, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');

    useEffect(() => {
        setSearch(filters.search ?? '');
    }, [filters.search]);

    const handleSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        const searchTerm = search.trim();

        router.get(
            '/admin/product-categories',
            searchTerm ? { search: searchTerm } : {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const clearSearch = () => {
        setSearch('');

        router.get(
            '/admin/product-categories',
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Productcategorieën" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {/* Paginatitel en nieuwe categorie */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Productcategorieën
                        </h1>

                        <p className="mt-1 text-sm text-muted-foreground">
                            Beheer de productcategorieën van Hoeveverkoop Gille.
                        </p>
                    </div>

                    <Link
                        href="/admin/product-categories/create"
                        className="inline-flex items-center justify-center whitespace-nowrap rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        + Nieuwe categorie
                    </Link>
                </div>

                {/* Categorieoverzicht */}
                <div className="overflow-hidden rounded-xl border bg-card">
                    {/* Titel en zoekfunctie */}
                    <div className="flex flex-col gap-4 border-b p-4 lg:flex-row lg:items-center lg:justify-between">
                        <div className="shrink-0">
                            <h2 className="font-semibold">
                                Categorieën ({categories.total})
                            </h2>

                            {filters.search && (
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Resultaten voor "{filters.search}"
                                </p>
                            )}
                        </div>

                        <form
                            onSubmit={handleSearch}
                            role="search"
                            className="flex w-full flex-col gap-2 sm:flex-row sm:items-center lg:w-auto"
                        >
                            <input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Naam of beschrijving..."
                                aria-label="Productcategorieën zoeken"
                                className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none transition-colors placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring sm:min-w-64 lg:w-80"
                            />

                            <button
                                type="submit"
                                className="inline-flex h-10 shrink-0 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                            >
                                Zoeken
                            </button>

                            {filters.search && (
                                <button
                                    type="button"
                                    onClick={clearSearch}
                                    className="inline-flex h-10 shrink-0 items-center justify-center rounded-md border px-4 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                                >
                                    Wissen
                                </button>
                            )}
                        </form>
                    </div>

                    {/* Categorietabel */}
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[800px] text-left text-sm">
                            <thead className="border-b bg-muted/50">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Categorie
                                    </th>

                                    <th className="px-4 py-3 font-medium">
                                        Beschrijving
                                    </th>

                                    <th className="px-4 py-3 text-center font-medium">
                                        Producten
                                    </th>

                                    <th className="px-4 py-3 text-center font-medium">
                                        Volgorde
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
                                {categories.data.map((category) => (
                                    <tr
                                        key={category.id}
                                        className="border-b transition-colors last:border-0 hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3">
                                            <div className="font-medium">
                                                {category.name}
                                            </div>

                                            <div className="mt-1 text-xs text-muted-foreground">
                                                {category.slug}
                                            </div>
                                        </td>

                                        <td className="max-w-xs px-4 py-3">
                                            {category.description ? (
                                                <p
                                                    className="truncate text-muted-foreground"
                                                    title={category.description}
                                                >
                                                    {category.description}
                                                </p>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    —
                                                </span>
                                            )}
                                        </td>

                                        <td className="px-4 py-3 text-center">
                                            {category.products_count}
                                        </td>

                                        <td className="px-4 py-3 text-center">
                                            {category.sort_order}
                                        </td>

                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    category.is_active
                                                        ? 'text-green-600 dark:text-green-400'
                                                        : 'text-muted-foreground'
                                                }
                                            >
                                                {category.is_active
                                                    ? 'Actief'
                                                    : 'Inactief'}
                                            </span>
                                        </td>

                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={`/admin/product-categories/${category.id}/edit`}
                                                className="inline-flex items-center justify-center rounded-md border px-3 py-1.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                                            >
                                                Bewerken
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>

                        {/* Geen categorieën gevonden */}
                        {categories.data.length === 0 && (
                            <div className="p-10 text-center">
                                <p className="text-sm font-medium">
                                    {filters.search
                                        ? 'Geen categorieën gevonden'
                                        : 'Nog geen productcategorieën'}
                                </p>

                                <p className="mt-1 text-sm text-muted-foreground">
                                    {filters.search
                                        ? 'Probeer een andere zoekterm of wis de zoekopdracht.'
                                        : 'Voeg je eerste productcategorie toe om van start te gaan.'}
                                </p>

                                {filters.search && (
                                    <button
                                        type="button"
                                        onClick={clearSearch}
                                        className="mt-4 text-sm font-medium underline underline-offset-4 hover:text-primary"
                                    >
                                        Alle categorieën tonen
                                    </button>
                                )}

                                {!filters.search && (
                                    <Link
                                        href="/admin/product-categories/create"
                                        className="mt-4 inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                                    >
                                        + Eerste categorie toevoegen
                                    </Link>
                                )}
                            </div>
                        )}
                    </div>
                </div>

                {/* Paginering */}
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-sm text-muted-foreground">
                        {categories.total === 0
                            ? 'Geen categorieën gevonden'
                            : `${categories.from}–${categories.to} van ${categories.total} categorieën`}
                    </p>

                    {categories.last_page > 1 && (
                        <div className="flex items-center gap-3">
                            {categories.prev_page_url ? (
                                <Link
                                    href={categories.prev_page_url}
                                    preserveScroll
                                    className="rounded-md border px-3 py-2 text-sm font-medium transition-colors hover:bg-accent"
                                >
                                    Vorige
                                </Link>
                            ) : (
                                <span className="rounded-md border px-3 py-2 text-sm text-muted-foreground opacity-50">
                                    Vorige
                                </span>
                            )}

                            <span className="text-sm text-muted-foreground">
                                Pagina {categories.current_page} van{' '}
                                {categories.last_page}
                            </span>

                            {categories.next_page_url ? (
                                <Link
                                    href={categories.next_page_url}
                                    preserveScroll
                                    className="rounded-md border px-3 py-2 text-sm font-medium transition-colors hover:bg-accent"
                                >
                                    Volgende
                                </Link>
                            ) : (
                                <span className="rounded-md border px-3 py-2 text-sm text-muted-foreground opacity-50">
                                    Volgende
                                </span>
                            )}
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}