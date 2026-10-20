import AppLayout from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Klantenbeheer',
        href: '/admin/customers',
    },
    {
        title: 'Nieuwe klant',
        href: '/admin/customers/create',
    },
];

export default function CustomerCreate() {
    const { data, setData, post, errors, processing } = useForm({
        company_name: '',
        vat_number: '',
        contact_name: '',
        email: '',
        phone: '',
        billing_street: '',
        billing_number: '',
        billing_postal_code: '',
        billing_city: '',
        billing_country: 'BE',
        delivery_street: '',
        delivery_number: '',
        delivery_postal_code: '',
        delivery_city: '',
        delivery_country: 'BE',
        delivery_instructions: '',
        is_active: true,
    });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Nieuwe klant" />

            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <div>
                    <Link
                        href="/admin/customers"
                        className="text-sm text-muted-foreground hover:underline"
                    >
                        ← Terug naar klantenbeheer
                    </Link>

                    <h1 className="mt-4 text-2xl font-semibold">
                        Nieuwe zakelijke klant
                    </h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Registreer een nieuwe zakelijke klant voor Hoeveverkoop Gille.
                    </p>
                </div>


                <form
                    onSubmit={(event) => {
                        event.preventDefault();

                        post('/admin/customers', {
                            preserveScroll: true,
                        });
                    }}
                    className="space-y-6"
                >
                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Bedrijfsgegevens
                        </h2>

                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Bedrijfsnaam"
                                name="company_name"
                                value={data.company_name}
                                onChange={(value) => setData('company_name', value)}
                                error={errors.company_name}
                                required
                            />

                            <Field
                                label="BTW-nummer"
                                name="vat_number"
                                value={data.vat_number}
                                onChange={(value) => setData('vat_number', value)}
                                error={errors.vat_number}
                            />

                            <Field
                                label="Contactpersoon"
                                name="contact_name"
                                value={data.contact_name}
                                onChange={(value) => setData('contact_name', value)}
                                error={errors.contact_name}
                                required
                            />

                            <Field
                                label="E-mailadres"
                                name="email"
                                type="email"
                                value={data.email}
                                onChange={(value) => setData('email', value)}
                                error={errors.email}
                                required
                            />

                            <Field
                                label="Telefoonnummer"
                                name="phone"
                                type="tel"
                                value={data.phone}
                                onChange={(value) => setData('phone', value)}
                                error={errors.phone}
                            />
                        </div>
                    </section>

                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Facturatieadres
                        </h2>

                        <AddressFields
                            prefix="billing"
                            data={data}
                            setData={setData}
                            errors={errors}
                        />
                    </section>

                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Leveradres
                        </h2>

                        <AddressFields
                            prefix="delivery"
                            data={data}
                            setData={setData}
                            errors={errors}
                        />

                        <div className="space-y-2">
                            <label
                                htmlFor="delivery_instructions"
                                className="block text-sm font-medium"
                            >
                                Leverinstructies
                            </label>

                            <textarea
                                id="delivery_instructions"
                                value={data.delivery_instructions}
                                onChange={(event) =>
                                    setData('delivery_instructions', event.target.value)
                                }
                                rows={3}
                                placeholder="Bijvoorbeeld: leveren aan de achterdeur."
                                className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            />

                            {errors.delivery_instructions && (
                                <p className="text-sm text-destructive">
                                    {errors.delivery_instructions}
                                </p>
                            )}
                        </div>
                    </section>

                    <section className="rounded-xl border bg-card p-5">
                        <label className="flex items-center gap-3">
                            <input
                                type="checkbox"
                                checked={data.is_active}
                                onChange={(event) =>
                                    setData('is_active', event.target.checked)
                                }
                                className="size-4"
                            />

                            <span className="text-sm font-medium">
                                Klant is actief
                            </span>
                        </label>

                        <p className="mt-2 text-sm text-muted-foreground">
                            Inactieve klanten kunnen later geen nieuwe bestellingen plaatsen.
                        </p>
                    </section>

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
                            Klant aanmaken
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}

type CustomerFormData = {
    company_name: string;
    vat_number: string;
    contact_name: string;
    email: string;
    phone: string;
    billing_street: string;
    billing_number: string;
    billing_postal_code: string;
    billing_city: string;
    billing_country: string;
    delivery_street: string;
    delivery_number: string;
    delivery_postal_code: string;
    delivery_city: string;
    delivery_country: string;
    delivery_instructions: string;
    is_active: boolean;
};

type AddressPrefix = 'billing' | 'delivery';

function AddressFields({
    prefix,
    data,
    setData,
    errors,
}: {
    prefix: AddressPrefix;
    data: CustomerFormData;
    setData: (key: keyof CustomerFormData, value: string) => void;
    errors: Partial<Record<keyof CustomerFormData, string>>;
}) {
    const fields = [
        { suffix: 'street', label: 'Straat' },
        { suffix: 'number', label: 'Huisnummer / bus' },
        { suffix: 'postal_code', label: 'Postcode' },
        { suffix: 'city', label: 'Gemeente' },
        { suffix: 'country', label: 'Landcode' },
    ] as const;

    return (
        <div className="grid gap-4 md:grid-cols-2">
            {fields.map((field) => {
                const key = `${prefix}_${field.suffix}` as keyof CustomerFormData;

                return (
                    <Field
                        key={key}
                        label={field.label}
                        name={key}
                        value={data[key] as string}
                        onChange={(value) => setData(key, value)}
                        error={errors[key]}
                    />
                );
            })}
        </div>
    );
}

function Field({
    label,
    name,
    value,
    onChange,
    error,
    type = 'text',
    required = false,
}: {
    label: string;
    name: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
    type?: string;
    required?: boolean;
}) {
    return (
        <div className="space-y-2">
            <label htmlFor={name} className="block text-sm font-medium">
                {label}
                {required && <span className="ml-1 text-destructive">*</span>}
            </label>

            <input
                id={name}
                name={name}
                type={type}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                required={required}
                className="w-full rounded-md border bg-background px-3 py-2 text-sm"
            />

            {error && (
                <p className="text-sm text-destructive">{error}</p>
            )}
        </div>
    );
}
