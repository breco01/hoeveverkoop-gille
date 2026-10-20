import AppLayout from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import type { BreadcrumbItem } from '@/types';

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

type Props = {
    customer: Customer;
};

const fields = [
    { name: 'company_name', label: 'Bedrijfsnaam', required: true },
    { name: 'vat_number', label: 'BTW-nummer' },
    { name: 'contact_name', label: 'Contactpersoon', required: true },
    { name: 'email', label: 'E-mailadres', type: 'email', required: true },
    { name: 'phone', label: 'Telefoonnummer', type: 'tel' },
] as const;

const addressFields = [
    { suffix: 'street', label: 'Straat' },
    { suffix: 'number', label: 'Huisnummer / bus' },
    { suffix: 'postal_code', label: 'Postcode' },
    { suffix: 'city', label: 'Gemeente' },
    { suffix: 'country', label: 'Landcode', required: true },
] as const;

export default function CustomerEdit({ customer }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Klantenbeheer',
            href: '/admin/customers',
        },
        {
            title: customer.company_name,
            href: `/admin/customers/${customer.id}/edit`,
        },
    ];

    const { data, setData, put, errors, processing } = useForm({
        company_name: customer.company_name,
        vat_number: customer.vat_number ?? '',
        contact_name: customer.contact_name,
        email: customer.email,
        phone: customer.phone ?? '',
        billing_street: customer.billing_street ?? '',
        billing_number: customer.billing_number ?? '',
        billing_postal_code: customer.billing_postal_code ?? '',
        billing_city: customer.billing_city ?? '',
        billing_country: customer.billing_country,
        delivery_street: customer.delivery_street ?? '',
        delivery_number: customer.delivery_number ?? '',
        delivery_postal_code: customer.delivery_postal_code ?? '',
        delivery_city: customer.delivery_city ?? '',
        delivery_country: customer.delivery_country,
        delivery_instructions: customer.delivery_instructions ?? '',
        is_active: customer.is_active,
    });

    type FormData = typeof data;
    type TextField = Exclude<keyof FormData, 'is_active'>;

    function renderField(
        name: TextField,
        label: string,
        required = false,
        type = 'text',
    ) {
        return (
            <div key={name} className="space-y-2">
                <label htmlFor={name} className="block text-sm font-medium">
                    {label}
                    {required && <span className="ml-1 text-destructive">*</span>}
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
                    <p className="text-sm text-destructive">
                        {errors[name]}
                    </p>
                )}
            </div>
        );
    }

    function renderAddress(prefix: 'billing' | 'delivery') {
        return (
            <div className="grid gap-4 md:grid-cols-2">
                {addressFields.map((field) => {
                    const name = `${prefix}_${field.suffix}` as TextField;

                    return renderField(
                        name,
                        field.label,
                        'required' in field ? field.required : false,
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
                        Gegevens van {customer.company_name} raadplegen en aanpassen.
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
                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Bedrijfsgegevens
                        </h2>

                        <div className="grid gap-4 md:grid-cols-2">
                            {fields.map((field) =>
                                renderField(
                                    field.name,
                                    field.label,
                                    'required' in field ? field.required : false,
                                    'type' in field ? field.type : 'text',
                                ),
                            )}
                        </div>
                    </section>

                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Facturatieadres
                        </h2>

                        {renderAddress('billing')}
                    </section>

                    <section className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Leveradres
                        </h2>

                        {renderAddress('delivery')}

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
                                    setData('delivery_instructions', event.target.value)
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
                            Inactieve klanten mogen geen nieuwe bestellingen plaatsen.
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
                            Wijzigingen opslaan
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}