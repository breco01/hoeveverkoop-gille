import { Form, Head, Link, usePage } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';

type PageProps = {
    auth: Auth;
};

export default function Profile({
    mustVerifyEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    status?: string;
}) {
    const { auth } = usePage<PageProps>().props;

    const isCustomer = auth.role === 'customer';

    return (
        <>
            <Head title="Profielinstellingen" />

            <h1 className="sr-only">Profielinstellingen</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profiel"
                    description={
                        isCustomer
                            ? 'Bekijk je persoonlijke contactgegevens.'
                            : 'Beheer je naam en e-mailadres.'
                    }
                />

                {isCustomer ? (
                    <div className="space-y-6">
                        <div className="grid gap-2">
                            <Label htmlFor="name">Naam</Label>

                            <Input
                                id="name"
                                className="mt-1 block w-full"
                                value={auth.user.name}
                                readOnly
                                aria-readonly="true"
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="email">E-mailadres</Label>

                            <Input
                                id="email"
                                type="email"
                                className="mt-1 block w-full"
                                value={auth.user.email}
                                readOnly
                                aria-readonly="true"
                            />
                        </div>

                        <p className="text-sm text-muted-foreground">
                            Je contactgegevens worden beheerd door
                            Hoeveverkoop Gille. Neem contact met ons op
                            als je gegevens gewijzigd moeten worden.
                        </p>
                    </div>
                ) : (
                    <Form
                        {...ProfileController.update.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        className="space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Naam</Label>

                                    <Input
                                        id="name"
                                        className="mt-1 block w-full"
                                        defaultValue={auth.user.name}
                                        name="name"
                                        required
                                        autoComplete="name"
                                        placeholder="Volledige naam"
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">E-mailadres</Label>

                                    <Input
                                        id="email"
                                        type="email"
                                        className="mt-1 block w-full"
                                        defaultValue={auth.user.email}
                                        name="email"
                                        required
                                        autoComplete="username"
                                        placeholder="E-mailadres"
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.email}
                                    />
                                </div>

                                {mustVerifyEmail &&
                                    auth.user.email_verified_at === null && (
                                        <div>
                                            <p className="text-sm text-muted-foreground">
                                                Je e-mailadres is nog niet
                                                geverifieerd.{' '}
                                                <Link
                                                    href={send()}
                                                    as="button"
                                                    className="text-foreground underline underline-offset-4"
                                                >
                                                    Verificatiemail opnieuw versturen
                                                </Link>
                                            </p>

                                            {status ===
                                                'verification-link-sent' && (
                                                    <p className="mt-2 text-sm font-medium text-green-600">
                                                        Er is een nieuwe
                                                        verificatiemail verstuurd.
                                                    </p>
                                                )}
                                        </div>
                                    )}

                                <div className="flex items-center gap-4">
                                    <Button
                                        disabled={processing}
                                        data-test="update-profile-button"
                                    >
                                        Opslaan
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                )}
            </div>

            {!isCustomer && <DeleteUser />}
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profielinstellingen',
            href: edit(),
        },
    ],
};