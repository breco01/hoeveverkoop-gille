import AppLayout from "@/layouts/app-layout";
import type { BreadcrumbItem } from "@/types";
import { Head, Link, useForm } from "@inertiajs/react";
import { useEffect, useState } from "react";
import type { ChangeEvent, FormEvent } from "react";

type ProductCategory = {
    id: number;
    name: string;
};

type Product = {
    id: number;
    product_category_id: number;
    name: string;
    slug: string;
    sku: string | null;
    description: string | null;
    unit: string;
    unit_quantity: string;
    stock_unit: "package" | "kg";
    packages_per_crate: number | null;
    kg_per_crate: string | null;
    price: string;
    sort_order: number;
    is_active: boolean;
    image_url: string | null;
};

type Props = {
    product: Product;
    categories: ProductCategory[];
};

const units = [
    { value: "kg", label: "Kilogram (kg)" },
    { value: "g", label: "Gram (g)" },
    { value: "zak", label: "Zak" },
    { value: "doos", label: "Doos" },
    { value: "stuk", label: "Stuk" },
    { value: "liter", label: "Liter" },
    { value: "bak", label: "Bak" },
];

export default function ProductEdit({ product, categories }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: "Productbeheer",
            href: "/admin/products",
        },
        {
            title: product.name,
            href: `/admin/products/${product.id}/edit`,
        },
    ];

    const { data, setData, post, errors, processing, isDirty } = useForm({
        product_category_id: String(product.product_category_id),
        name: product.name,
        sku: product.sku ?? "",
        description: product.description ?? "",
        unit: product.unit,
        unit_quantity: String(product.unit_quantity),
        stock_unit: product.stock_unit,
        packages_per_crate:
            product.packages_per_crate !== null
                ? String(product.packages_per_crate)
                : "",
        kg_per_crate:
            product.kg_per_crate !== null ? String(product.kg_per_crate) : "",
        price: String(product.price),
        sort_order: String(product.sort_order),
        is_active: product.is_active,
        image: null as File | null,
        remove_image: false,
        _method: "put",
    });

    const [imagePreview, setImagePreview] = useState<string | null>(null);
    const [imageError, setImageError] = useState<string | null>(null);

    useEffect(() => {
        if (!data.image) {
            setImagePreview(null);
            return;
        }

        const objectUrl = URL.createObjectURL(data.image);
        setImagePreview(objectUrl);

        return () => URL.revokeObjectURL(objectUrl);
    }, [data.image]);

    const handleImageChange = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0] ?? null;
        setImageError(null);

        if (!file) {
            setData("image", null);
            return;
        }

        if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
            setImageError("Kies een JPG-, PNG- of WebP-afbeelding.");
            setData("image", null);
            event.target.value = "";
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            setImageError("De afbeelding mag maximaal 5 MB groot zijn.");
            setData("image", null);
            event.target.value = "";
            return;
        }

        setData((previous) => ({
            ...previous,
            image: file,
            remove_image: false,
        }));
    };

    const clearSelectedImage = () => {
        setData("image", null);
        setImageError(null);
        const input = document.getElementById(
            "image",
        ) as HTMLInputElement | null;
        if (input) input.value = "";
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        post(`/admin/products/${product.id}`, {
            preserveScroll: true,
            forceFormData: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Product bewerken - ${product.name}`} />

            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                {/* Paginatitel */}
                <div>
                    <Link
                        href="/admin/products"
                        className="text-sm text-muted-foreground hover:underline"
                    >
                        ← Terug naar productbeheer
                    </Link>

                    <h1 className="mt-4 text-2xl font-semibold">
                        Product bewerken
                    </h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Pas de gegevens en instellingen van dit product aan.
                    </p>
                </div>

                <form onSubmit={handleSubmit} className="space-y-6">
                    {/* Compacte productafbeelding */}
                    <section className="rounded-xl border bg-card p-4">
                        <div className="flex items-center gap-4">
                            <div className="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted/40">
                                {imagePreview ||
                                (product.image_url && !data.remove_image) ? (
                                    <img
                                        src={
                                            imagePreview ??
                                            product.image_url ??
                                            undefined
                                        }
                                        alt={`Afbeelding van ${product.name}`}
                                        className="h-full w-full object-cover"
                                    />
                                ) : (
                                    <span className="text-center text-[10px] text-muted-foreground">
                                        Geen foto
                                    </span>
                                )}
                            </div>
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-medium">
                                    Productafbeelding
                                </p>
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    Optioneel · JPG, PNG of WebP · max. 5 MB
                                </p>
                                <div className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2">
                                    <label
                                        htmlFor="image"
                                        className="inline-flex cursor-pointer items-center rounded-md border px-3 py-1.5 text-xs font-medium transition-colors hover:bg-accent"
                                    >
                                        {data.image ||
                                        (product.image_url &&
                                            !data.remove_image)
                                            ? "Afbeelding wijzigen"
                                            : "Afbeelding toevoegen"}
                                    </label>
                                    <input
                                        id="image"
                                        name="image"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        onChange={handleImageChange}
                                        aria-label="Productafbeelding selecteren"
                                        aria-invalid={Boolean(
                                            errors.image || imageError,
                                        )}
                                        className="sr-only"
                                    />
                                    {data.image ? (
                                        <button
                                            type="button"
                                            onClick={clearSelectedImage}
                                            className="text-xs text-muted-foreground hover:underline"
                                        >
                                            Selectie annuleren
                                        </button>
                                    ) : product.image_url ? (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setData(
                                                    "remove_image",
                                                    !data.remove_image,
                                                )
                                            }
                                            className="text-xs text-destructive hover:underline"
                                        >
                                            {data.remove_image
                                                ? "Verwijderen ongedaan maken"
                                                : "Afbeelding verwijderen"}
                                        </button>
                                    ) : null}
                                </div>
                                {data.remove_image && !data.image && (
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        De afbeelding wordt verwijderd na het
                                        opslaan.
                                    </p>
                                )}
                                {(errors.image || imageError) && (
                                    <p className="mt-2 text-xs text-destructive">
                                        {imageError || errors.image}
                                    </p>
                                )}
                                {errors.remove_image && (
                                    <p className="mt-2 text-xs text-destructive">
                                        {errors.remove_image}
                                    </p>
                                )}
                            </div>
                        </div>
                    </section>

                    {/* Algemene productgegevens */}
                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Productgegevens
                        </h2>

                        <div className="grid gap-4 md:grid-cols-2">
                            {/* Productnaam */}
                            <div className="space-y-2">
                                <label
                                    htmlFor="name"
                                    className="block text-sm font-medium"
                                >
                                    Productnaam
                                    <span className="ml-1 text-destructive">
                                        *
                                    </span>
                                </label>

                                <input
                                    id="name"
                                    name="name"
                                    type="text"
                                    value={data.name}
                                    onChange={(event) =>
                                        setData("name", event.target.value)
                                    }
                                    maxLength={255}
                                    required
                                    aria-invalid={Boolean(errors.name)}
                                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                />

                                {errors.name && (
                                    <p className="text-sm text-destructive">
                                        {errors.name}
                                    </p>
                                )}

                                <p className="text-xs text-muted-foreground">
                                    Als je de productnaam wijzigt, wordt de
                                    URL-vriendelijke naam automatisch
                                    bijgewerkt.
                                </p>
                            </div>

                            {/* Productcategorie */}
                            <div className="space-y-2">
                                <label
                                    htmlFor="product_category_id"
                                    className="block text-sm font-medium"
                                >
                                    Productcategorie
                                    <span className="ml-1 text-destructive">
                                        *
                                    </span>
                                </label>

                                <select
                                    id="product_category_id"
                                    name="product_category_id"
                                    value={data.product_category_id}
                                    onChange={(event) =>
                                        setData(
                                            "product_category_id",
                                            event.target.value,
                                        )
                                    }
                                    required
                                    aria-invalid={Boolean(
                                        errors.product_category_id,
                                    )}
                                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                >
                                    {categories.map((category) => (
                                        <option
                                            key={category.id}
                                            value={String(category.id)}
                                        >
                                            {category.name}
                                        </option>
                                    ))}
                                </select>

                                {errors.product_category_id && (
                                    <p className="text-sm text-destructive">
                                        {errors.product_category_id}
                                    </p>
                                )}
                            </div>

                            {/* SKU */}
                            <div className="space-y-2 md:col-span-2">
                                <label
                                    htmlFor="sku"
                                    className="block text-sm font-medium"
                                >
                                    SKU / productcode
                                </label>

                                <input
                                    id="sku"
                                    name="sku"
                                    type="text"
                                    value={data.sku}
                                    onChange={(event) =>
                                        setData("sku", event.target.value)
                                    }
                                    placeholder="Bijvoorbeeld: AARD-BIN-10"
                                    maxLength={100}
                                    aria-invalid={Boolean(errors.sku)}
                                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                />

                                {errors.sku && (
                                    <p className="text-sm text-destructive">
                                        {errors.sku}
                                    </p>
                                )}

                                <p className="text-xs text-muted-foreground">
                                    Optioneel. De productcode moet uniek zijn.
                                </p>
                            </div>
                        </div>

                        {/* Beschrijving */}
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
                                    setData("description", event.target.value)
                                }
                                rows={4}
                                maxLength={5000}
                                placeholder="Geef een beschrijving van het product."
                                aria-invalid={Boolean(errors.description)}
                                className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            />

                            {errors.description && (
                                <p className="text-sm text-destructive">
                                    {errors.description}
                                </p>
                            )}
                        </div>
                    </section>

                    {/* Verkoopeenheid en prijs */}
                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Verkoopeenheid en prijs
                        </h2>

                        <div className="grid gap-4 md:grid-cols-2">
                            {/* Productsoort */}
                            <div className="space-y-2 md:col-span-2">
                                <label
                                    htmlFor="stock_unit"
                                    className="block text-sm font-medium"
                                >
                                    Productsoort
                                    <span className="ml-1 text-destructive">
                                        *
                                    </span>
                                </label>

                                <select
                                    id="stock_unit"
                                    name="stock_unit"
                                    value={data.stock_unit}
                                    onChange={(event) =>
                                        setData(
                                            "stock_unit",
                                            event.target.value as
                                                | "package"
                                                | "kg",
                                        )
                                    }
                                    required
                                    aria-invalid={Boolean(errors.stock_unit)}
                                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                >
                                    <option value="package">
                                        Verpakt product (zakken per bak)
                                    </option>
                                    <option value="kg">
                                        Bulkproduct (per kilogram)
                                    </option>
                                </select>

                                {errors.stock_unit && (
                                    <p className="text-sm text-destructive">
                                        {errors.stock_unit}
                                    </p>
                                )}
                            </div>

                            {/* Eenheid */}
                            <div className="space-y-2">
                                <label
                                    htmlFor="unit"
                                    className="block text-sm font-medium"
                                >
                                    Eenheid
                                    <span className="ml-1 text-destructive">
                                        *
                                    </span>
                                </label>

                                <select
                                    id="unit"
                                    name="unit"
                                    value={data.unit}
                                    onChange={(event) =>
                                        setData("unit", event.target.value)
                                    }
                                    required
                                    aria-invalid={Boolean(errors.unit)}
                                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                >
                                    {!units.some(
                                        (unit) => unit.value === data.unit,
                                    ) && (
                                        <option value={data.unit}>
                                            {data.unit}
                                        </option>
                                    )}

                                    {units.map((unit) => (
                                        <option
                                            key={unit.value}
                                            value={unit.value}
                                        >
                                            {unit.label}
                                        </option>
                                    ))}
                                </select>

                                {errors.unit && (
                                    <p className="text-sm text-destructive">
                                        {errors.unit}
                                    </p>
                                )}
                            </div>

                            {/* Hoeveelheid */}
                            <div className="space-y-2">
                                <label
                                    htmlFor="unit_quantity"
                                    className="block text-sm font-medium"
                                >
                                    Hoeveelheid per eenheid
                                    <span className="ml-1 text-destructive">
                                        *
                                    </span>
                                </label>

                                <input
                                    id="unit_quantity"
                                    name="unit_quantity"
                                    type="number"
                                    min="0.001"
                                    max="9999999.999"
                                    step="0.001"
                                    value={data.unit_quantity}
                                    onChange={(event) =>
                                        setData(
                                            "unit_quantity",
                                            event.target.value,
                                        )
                                    }
                                    required
                                    aria-invalid={Boolean(errors.unit_quantity)}
                                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                />

                                {errors.unit_quantity && (
                                    <p className="text-sm text-destructive">
                                        {errors.unit_quantity}
                                    </p>
                                )}
                            </div>

                            {/* Aantal zakken per bak */}
                            {data.stock_unit === "package" && (
                                <div className="space-y-2">
                                    <label
                                        htmlFor="packages_per_crate"
                                        className="block text-sm font-medium"
                                    >
                                        Aantal zakken per bak
                                    </label>

                                    <input
                                        id="packages_per_crate"
                                        name="packages_per_crate"
                                        type="number"
                                        min="1"
                                        max="1000"
                                        step="1"
                                        value={data.packages_per_crate}
                                        onChange={(event) =>
                                            setData(
                                                "packages_per_crate",
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Bijvoorbeeld: 4"
                                        required
                                        aria-invalid={Boolean(
                                            errors.packages_per_crate,
                                        )}
                                        className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                    />

                                    {errors.packages_per_crate && (
                                        <p className="text-sm text-destructive">
                                            {errors.packages_per_crate}
                                        </p>
                                    )}

                                    <p className="text-xs text-muted-foreground">
                                        Bijvoorbeeld 4 zakken van 5 kg of 6
                                        zakken van 2,5 kg.
                                    </p>
                                </div>
                            )}

                            {/* Aantal kilogram per bak */}
                            {data.stock_unit === "kg" && (
                                <div className="space-y-2">
                                    <label
                                        htmlFor="kg_per_crate"
                                        className="block text-sm font-medium"
                                    >
                                        Aantal kilogram per bak
                                        <span className="ml-1 text-destructive">
                                            *
                                        </span>
                                    </label>

                                    <input
                                        id="kg_per_crate"
                                        name="kg_per_crate"
                                        type="number"
                                        min="0.001"
                                        max="9999999.999"
                                        step="0.001"
                                        value={data.kg_per_crate}
                                        onChange={(event) =>
                                            setData(
                                                "kg_per_crate",
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Bijvoorbeeld: 25"
                                        required
                                        aria-invalid={Boolean(
                                            errors.kg_per_crate,
                                        )}
                                        className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                    />

                                    {errors.kg_per_crate && (
                                        <p className="text-sm text-destructive">
                                            {errors.kg_per_crate}
                                        </p>
                                    )}

                                    <p className="text-xs text-muted-foreground">
                                        Bepaal zelf hoeveel kilogram bulkproduct
                                        er in één bak zit.
                                    </p>
                                </div>
                            )}

                            {/* Verkoopprijs */}
                            <div className="space-y-2">
                                <label
                                    htmlFor="price"
                                    className="block text-sm font-medium"
                                >
                                    Verkoopprijs (€)
                                    <span className="ml-1 text-destructive">
                                        *
                                    </span>
                                </label>

                                <input
                                    id="price"
                                    name="price"
                                    type="number"
                                    min="0"
                                    max="99999999.99"
                                    step="0.01"
                                    value={data.price}
                                    onChange={(event) =>
                                        setData("price", event.target.value)
                                    }
                                    required
                                    aria-invalid={Boolean(errors.price)}
                                    className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                />

                                {errors.price && (
                                    <p className="text-sm text-destructive">
                                        {errors.price}
                                    </p>
                                )}

                                <p className="text-xs text-muted-foreground">
                                    {data.stock_unit === "package"
                                        ? "De verkoopprijs per individuele zak."
                                        : "De verkoopprijs per kilogram."}
                                </p>
                            </div>

                            {/* Berekende bakprijs */}
                            {data.price !== "" &&
                                Number(
                                    data.stock_unit === "package"
                                        ? data.packages_per_crate
                                        : data.kg_per_crate,
                                ) > 0 && (
                                    <div className="rounded-lg border bg-muted/30 p-4 md:col-span-2">
                                        <p className="text-sm text-muted-foreground">
                                            Berekende verkoopprijs per bak
                                        </p>

                                        <p className="mt-1 text-2xl font-semibold">
                                            {(
                                                Math.round(
                                                    Number(data.price) *
                                                        Number(
                                                            data.stock_unit ===
                                                                "package"
                                                                ? data.packages_per_crate
                                                                : data.kg_per_crate,
                                                        ) *
                                                        100,
                                                ) / 100
                                            ).toLocaleString("nl-BE", {
                                                style: "currency",
                                                currency: "EUR",
                                            })}
                                        </p>

                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {data.stock_unit === "package"
                                                ? `${data.packages_per_crate} zakken`
                                                : `${data.kg_per_crate} kg`}
                                            {" × "}
                                            {Number(data.price).toLocaleString(
                                                "nl-BE",
                                                {
                                                    style: "currency",
                                                    currency: "EUR",
                                                },
                                            )}
                                            {data.stock_unit === "package"
                                                ? " per zak"
                                                : " per kg"}
                                        </p>

                                        <p className="mt-2 text-xs text-muted-foreground">
                                            Exclusief terugbetaalbare
                                            bakwaarborg.
                                        </p>
                                    </div>
                                )}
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
                                min="0"
                                step="1"
                                value={data.sort_order}
                                onChange={(event) =>
                                    setData("sort_order", event.target.value)
                                }
                                required
                                aria-invalid={Boolean(errors.sort_order)}
                                className="w-full rounded-md border bg-background px-3 py-2 text-sm md:max-w-xs"
                            />

                            {errors.sort_order && (
                                <p className="text-sm text-destructive">
                                    {errors.sort_order}
                                </p>
                            )}

                            <p className="text-xs text-muted-foreground">
                                Producten met een lager nummer worden eerst
                                weergegeven.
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
                                    setData("is_active", event.target.checked)
                                }
                                className="size-4"
                            />

                            <span className="text-sm font-medium">
                                Product is actief
                            </span>
                        </label>

                        {errors.is_active && (
                            <p className="mt-2 text-sm text-destructive">
                                {errors.is_active}
                            </p>
                        )}

                        <p className="mt-2 text-sm text-muted-foreground">
                            Hiermee bepaal je of dit product actief is. De
                            beschikbaarheid voor klanten wordt later gekoppeld
                            aan deze instelling en het voorraadbeheer.
                        </p>
                    </section>

                    {/* Actieknoppen */}
                    <div className="flex justify-end gap-3">
                        <Link
                            href="/admin/products"
                            className="rounded-md border px-4 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                        >
                            Annuleren
                        </Link>

                        <button
                            type="submit"
                            disabled={processing || !isDirty}
                            className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {processing
                                ? "Wijzigingen opslaan..."
                                : "Wijzigingen opslaan"}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
