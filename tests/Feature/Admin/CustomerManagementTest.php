<?php

namespace Tests\Feature\Admin;

use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Notification;
use App\Notifications\CustomerInvitation;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['display_name' => ucfirst(str_replace('_', ' ', $roleName))]
        );

        $user = User::factory()->create([
            'role_id' => $role->id,
        ]);

        if ($roleName === 'customer') {
            $customer = Customer::create([
                'company_name' => 'Testbedrijf ' . $user->id,
                'contact_name' => $user->name,
                'email' => $user->email,
                'is_active' => true,
            ]);

            $user->customer()->associate($customer);
            $user->save();
        }

        return $user;
    }

    public function test_admin_can_view_customers(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk();
    }

    public function test_admin_can_create_customer(): void
    {
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Testbedrijf BV',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@example.com',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ]);

        $response->assertRedirect(
            route('admin.customers.index')
        );

        $this->assertDatabaseHas('customers', [
            'company_name' => 'Testbedrijf BV',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@example.com',
            'is_active' => true,
        ]);
    }

    public function test_creating_customer_automatically_creates_user_account(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $customer = Customer::where('email', 'jan@demarkt.be')->firstOrFail();

        $user = User::where('email', 'jan@demarkt.be')->firstOrFail();

        $this->assertSame('Jan Peeters', $user->name);
        $this->assertSame($customer->id, $user->customer_id);
        $this->assertSame('customer', $user->role->name);

        $this->assertSame(1, $customer->users()->count());
    }

    public function test_customer_cannot_access_customer_management(): void
    {
        $customer = $this->createUserWithRole('customer');

        $this->actingAs($customer)
            ->get(route('admin.customers.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('admin.customers.create'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Ongeoorloofd bedrijf',
                'contact_name' => 'Testpersoon',
                'email' => 'test@example.com',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('customers', [
            'company_name' => 'Ongeoorloofd bedrijf',
        ]);
    }

    public function test_required_customer_fields_are_validated(): void
    {
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->post(route('admin.customers.store'), []);

        $response->assertSessionHasErrors([
            'company_name',
            'contact_name',
            'email',
            'billing_country',
            'delivery_country',
            'is_active',
        ]);

        $this->assertSame(0, Customer::count());
    }

    public function test_system_admin_can_create_customer(): void
    {
        $systemAdmin = $this->createUserWithRole('system_admin');

        $this->actingAs($systemAdmin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Systeemtest BV',
                'contact_name' => 'Testpersoon',
                'email' => 'system@example.com',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $this->assertDatabaseHas('customers', [
            'company_name' => 'Systeemtest BV',
        ]);
    }

    public function test_admin_can_view_customer_edit_form(): void
    {
        $admin = $this->createUserWithRole('admin');

        $customer = Customer::create([
            'company_name' => 'Testbedrijf BV',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@example.com',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.edit', $customer))
            ->assertOk();
    }

    public function test_admin_can_update_customer(): void
    {
        $admin = $this->createUserWithRole('admin');

        $customer = Customer::create([
            'company_name' => 'Oude bedrijfsnaam',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@example.com',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer), [
                'company_name' => 'Nieuwe bedrijfsnaam',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@example.com',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'company_name' => 'Nieuwe bedrijfsnaam',
        ]);

        $this->assertSame(1, Customer::count());
    }

    public function test_updating_customer_synchronizes_user_account(): void
    {
        $admin = $this->createUserWithRole('admin');

        $role = Role::firstOrCreate(
            ['name' => 'customer'],
            ['display_name' => 'Klant']
        );

        $customer = Customer::create([
            'company_name' => 'Restaurant De Markt',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'email_verified_at' => now(),
            'role_id' => $role->id,
            'customer_id' => $customer->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Pieter Janssens',
                'email' => 'pieter@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $customer->refresh();
        $user->refresh();

        $this->assertSame('Pieter Janssens', $customer->contact_name);
        $this->assertSame('pieter@demarkt.be', $customer->email);

        $this->assertSame('Pieter Janssens', $user->name);
        $this->assertSame('pieter@demarkt.be', $user->email);
        $this->assertSame($customer->id, $user->customer_id);

        // Een gewijzigd e-mailadres moet opnieuw geverifieerd worden.
        $this->assertNull($user->email_verified_at);

        // Er mag geen tweede gebruikersaccount ontstaan.
        $this->assertSame(1, $customer->users()->count());
    }

    public function test_admin_can_deactivate_customer(): void
    {
        $admin = $this->createUserWithRole('admin');

        $customer = Customer::create([
            'company_name' => 'Testbedrijf BV',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@example.com',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer), [
                'company_name' => 'Testbedrijf BV',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@example.com',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => false,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'is_active' => false,
        ]);
    }

    public function test_deactivated_customer_loses_access(): void
    {
        $role = Role::firstOrCreate(
            ['name' => 'customer'],
            ['display_name' => 'Klant']
        );

        $customer = Customer::create([
            'company_name' => 'Restaurant De Markt',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'email_verified_at' => now(),
            'role_id' => $role->id,
            'customer_id' => $customer->id,
        ]);

        // Een actieve klant heeft toegang tot zijn dashboard.
        $this->actingAs($user)
            ->get(route('customer.dashboard'))
            ->assertOk();

        // Geert deactiveert de zakelijke klant.
        $customer->update([
            'is_active' => false,
        ]);

        // De bestaande sessie wordt bij het volgende verzoek beëindigd.
        $this->get(route('customer.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        // Een nieuwe loginpoging wordt eveneens geweigerd.
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_customer_cannot_edit_or_update_business_customer(): void
    {
        $user = $this->createUserWithRole('customer');

        $customer = Customer::create([
            'company_name' => 'Beveiligd bedrijf',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@example.com',
        ]);

        $this->actingAs($user)
            ->get(route('admin.customers.edit', $customer))
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('admin.customers.update', $customer), [
                'company_name' => 'Ongeoorloofde wijziging',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@example.com',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => false,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'company_name' => 'Beveiligd bedrijf',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_search_customers_by_company_name(): void
    {
        $admin = $this->createUserWithRole('admin');

        Customer::create([
            'company_name' => 'Hoeveverkoop Gille',
            'contact_name' => 'Geert',
            'email' => 'geert@example.com',
        ]);

        Customer::create([
            'company_name' => 'Delhaize Hoeilaart',
            'contact_name' => 'Jan',
            'email' => 'jan@example.com',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['search' => 'Gille']))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/customers/index')
                    ->has('customers.data', 1)
                    ->where('customers.data.0.company_name', 'Hoeveverkoop Gille')
                    ->where('filters.search', 'Gille')
            );
    }

    public function test_admin_can_search_customers_by_contact_name(): void
    {
        $admin = $this->createUserWithRole('admin');

        Customer::create([
            'company_name' => 'Bedrijf A',
            'contact_name' => 'Geert Janssens',
            'email' => 'bedrijf-a@example.com',
        ]);

        Customer::create([
            'company_name' => 'Bedrijf B',
            'contact_name' => 'Jan Peeters',
            'email' => 'bedrijf-b@example.com',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['search' => 'Janssens']))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/customers/index')
                    ->has('customers.data', 1)
                    ->where('customers.data.0.contact_name', 'Geert Janssens')
            );
    }

    public function test_admin_can_search_customers_by_email(): void
    {
        $admin = $this->createUserWithRole('admin');

        Customer::create([
            'company_name' => 'Bedrijf A',
            'contact_name' => 'Geert',
            'email' => 'geert@gille.be',
        ]);

        Customer::create([
            'company_name' => 'Bedrijf B',
            'contact_name' => 'Jan',
            'email' => 'jan@example.com',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['search' => 'gille.be']))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/customers/index')
                    ->has('customers.data', 1)
                    ->where('customers.data.0.email', 'geert@gille.be')
            );
    }

    public function test_customer_list_is_paginated(): void
    {
        $admin = $this->createUserWithRole('admin');

        for ($i = 1; $i <= 20; $i++) {
            Customer::create([
                'company_name' => sprintf('Testbedrijf %02d', $i),
                'contact_name' => 'Contactpersoon',
                'email' => "contact{$i}@example.com",
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/customers/index')
                    ->has('customers.data', 15)
                    ->where('customers.total', 20)
                    ->where('customers.current_page', 1)
                    ->where('customers.last_page', 2)
            );

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['page' => 2]))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/customers/index')
                    ->has('customers.data', 5)
                    ->where('customers.total', 20)
                    ->where('customers.current_page', 2)
            );
    }

    public function test_customer_cannot_have_multiple_user_accounts(): void
    {
        $role = Role::firstOrCreate(
            ['name' => 'customer'],
            ['display_name' => 'Klant']
        );

        $customer = Customer::create([
            'company_name' => 'Restaurant De Markt',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'role_id' => $role->id,
            'customer_id' => $customer->id,
        ]);

        // De database moet een tweede account voor dezelfde klant weigeren.
        $this->expectException(
            \Illuminate\Database\UniqueConstraintViolationException::class
        );

        User::factory()->create([
            'name' => 'Pieter Janssens',
            'email' => 'pieter@demarkt.be',
            'role_id' => $role->id,
            'customer_id' => $customer->id,
        ]);
    }

    public function test_search_filter_is_preserved_during_pagination(): void
    {
        $admin = $this->createUserWithRole('admin');

        for ($i = 1; $i <= 18; $i++) {
            Customer::create([
                'company_name' => sprintf('Gille Klant %02d', $i),
                'contact_name' => 'Contactpersoon',
                'email' => "gille{$i}@example.com",
            ]);
        }

        for ($i = 1; $i <= 5; $i++) {
            Customer::create([
                'company_name' => sprintf('Ander Bedrijf %02d', $i),
                'contact_name' => 'Andere contactpersoon',
                'email' => "ander{$i}@example.com",
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.customers.index', [
                'search' => 'Gille',
                'page' => 2,
            ]))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/customers/index')
                    ->has('customers.data', 3)
                    ->where('customers.total', 18)
                    ->where('customers.current_page', 2)
                    ->where('filters.search', 'Gille')
                    ->where(
                        'customers.prev_page_url',
                        fn($url) => is_string($url)
                            && str_contains($url, 'search=Gille')
                    )
            );
    }

    public function test_creating_customer_sends_account_activation_email(): void
    {
        Notification::fake();

        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $user = User::where('email', 'jan@demarkt.be')->firstOrFail();

        Notification::assertSentTo(
            $user,
            CustomerInvitation::class,
            function (CustomerInvitation $notification) use ($user) {
                $mail = $notification->toMail($user);

                return $mail->subject ===
                    'Welkom bij het bestelplatform van Hoeveverkoop Gille'
                    && count($mail->actionUrl ? [$mail->actionUrl] : []) === 1;
            }
        );

        Notification::assertSentToTimes(
            $user,
            CustomerInvitation::class,
            1
        );
    }

    public function test_customer_invitation_contains_valid_password_reset_token(): void
    {
        Notification::fake();

        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $user = User::where('email', 'jan@demarkt.be')->firstOrFail();

        $notifications = Notification::sent(
            $user,
            \App\Notifications\CustomerInvitation::class
        );

        $this->assertCount(1, $notifications);

        $mail = $notifications[0]->toMail($user);

        $this->assertNotEmpty($mail->actionUrl);

        $url = $mail->actionUrl;

        $path = parse_url($url, PHP_URL_PATH);

        $this->assertNotFalse($path);

        $token = basename($path);

        $this->assertTrue(
            \Illuminate\Support\Facades\Password::broker()->tokenExists(
                $user,
                $token
            )
        );

        $this->assertStringContainsString(
            'jan%40demarkt.be',
            $url
        );
    }

    public function test_customer_can_activate_account_using_invitation_token(): void
    {
        Notification::fake();

        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $user = User::where('email', 'jan@demarkt.be')->firstOrFail();

        $notifications = Notification::sent(
            $user,
            \App\Notifications\CustomerInvitation::class
        );

        $this->assertCount(1, $notifications);

        $mail = $notifications[0]->toMail($user);

        $this->assertNotEmpty($mail->actionUrl);

        $path = parse_url($mail->actionUrl, PHP_URL_PATH);

        $this->assertIsString($path);

        $token = basename($path);

        // Controleer dat het uitnodigingstoken geldig is.
        $this->assertTrue(
            \Illuminate\Support\Facades\Password::broker()
                ->tokenExists($user, $token)
        );

        // Log de beheerder uit voordat de klant zijn account activeert.
        auth()->logout();

        // De klant opent de uitnodigingslink.
        $this->get($mail->actionUrl)
            ->assertOk();

        // De klant stelt zijn eigen wachtwoord in.
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'MijnVeiligWachtwoord123!',
            'password_confirmation' => 'MijnVeiligWachtwoord123!',
        ])->assertSessionHasNoErrors();

        // Het nieuwe wachtwoord is correct opgeslagen.
        $user->refresh();

        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check(
                'MijnVeiligWachtwoord123!',
                $user->password
            )
        );

        // Het gebruikte uitnodigingstoken is ongeldig gemaakt.
        $this->assertFalse(
            \Illuminate\Support\Facades\Password::broker()
                ->tokenExists($user, $token)
        );
    }

    public function test_new_customer_must_verify_email_before_accessing_dashboard(): void
    {
        $role = Role::firstOrCreate(
            ['name' => 'customer'],
            ['display_name' => 'Klant']
        );

        $customer = Customer::create([
            'company_name' => 'Restaurant De Markt',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'is_active' => true,
        ]);

        $user = User::factory()->unverified()->create([
            'name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'password' => 'MijnVeiligWachtwoord123!',
            'role_id' => $role->id,
            'customer_id' => $customer->id,
        ]);

        // De klant meldt zich aan met zijn eigen wachtwoord.
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'MijnVeiligWachtwoord123!',
        ]);

        $this->assertAuthenticatedAs($user);

        // Zonder e-mailverificatie mag de klant zijn dashboard niet openen.
        $this->get(route('customer.dashboard'))
            ->assertRedirect(route('verification.notice'));

        // Simuleer een succesvolle e-mailverificatie.
        $user->markEmailAsVerified();

        // Vernieuw de ingelogde gebruiker met de actuele databasegegevens.
        auth()->setUser($user->fresh());

        // Na verificatie krijgt de klant toegang.
        $this->get(route('customer.dashboard'))
            ->assertOk();
    }

    public function test_customer_receives_verification_email_only_on_first_activation(): void
    {
        Notification::fake();

        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $user = User::where('email', 'jan@demarkt.be')->firstOrFail();

        $this->assertNull($user->password_activated_at);
        $this->assertFalse($user->hasVerifiedEmail());

        // De uitnodiging werd verstuurd.
        Notification::assertSentTo(
            $user,
            \App\Notifications\CustomerInvitation::class
        );

        // Eerste wachtwoordinstelling.
        app(\App\Actions\Fortify\ResetUserPassword::class)->reset($user, [
            'password' => 'MijnVeiligWachtwoord123!',
            'password_confirmation' => 'MijnVeiligWachtwoord123!',
        ]);

        $user->refresh();

        $this->assertNotNull($user->password_activated_at);

        Notification::assertSentToTimes(
            $user,
            \Illuminate\Auth\Notifications\VerifyEmail::class,
            1
        );

        $firstActivationDate = $user->password_activated_at;

        // Een latere wachtwoordreset.
        app(\App\Actions\Fortify\ResetUserPassword::class)->reset($user, [
            'password' => 'MijnNieuwWachtwoord456!',
            'password_confirmation' => 'MijnNieuwWachtwoord456!',
        ]);

        $user->refresh();

        $this->assertEquals(
            $firstActivationDate,
            $user->password_activated_at
        );

        Notification::assertSentToTimes(
            $user,
            \Illuminate\Auth\Notifications\VerifyEmail::class,
            1
        );

        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check(
                'MijnNieuwWachtwoord456!',
                $user->password
            )
        );
    }

    /**
     * Test that a customer can verify their email and access the dashboard.
     */
    public function test_customer_can_verify_email_and_access_dashboard(): void
    {
        $role = Role::firstOrCreate(
            ['name' => 'customer'],
            ['display_name' => 'Klant']
        );

        $customer = Customer::create([
            'company_name' => 'Restaurant De Markt',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'is_active' => true,
        ]);

        $user = User::factory()->unverified()->create([
            'name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'role_id' => $role->id,
            'customer_id' => $customer->id,
            'password_activated_at' => now(),
        ]);

        // De klant is aangemeld, maar nog niet geverifieerd.
        $this->actingAs($user);

        $this->assertFalse($user->hasVerifiedEmail());

        $this->get(route('customer.dashboard'))
            ->assertRedirect(route('verification.notice'));

        // Genereer een echte, tijdelijk ondertekende verificatielink.
        $verificationUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        // De klant opent de verificatielink.
        $this->get($verificationUrl)
            ->assertRedirect();

        // Controleer of het e-mailadres geverifieerd is.
        $user->refresh();

        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertNotNull($user->email_verified_at);

        // Vernieuw de ingelogde gebruiker.
        auth()->setUser($user);

        // De klant krijgt nu toegang tot zijn dashboard.
        $this->get(route('customer.dashboard'))
            ->assertOk();
    }

    public function test_customer_can_activate_account_using_a_new_password_reset_token(): void
    {
        Notification::fake();

        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $user = User::where('email', 'jan@demarkt.be')->firstOrFail();

        $this->assertNull($user->password_activated_at);

        // Simuleer een nieuwe wachtwoordresetlink.
        $token = \Illuminate\Support\Facades\Password::broker()
            ->createToken($user);

        // De beheerder is nog aangemeld na het aanmaken van de klant.
        // De klant moet de wachtwoordreset als niet-aangemelde gebruiker uitvoeren.
        auth()->logout();

        $this->assertGuest();

        // De klant stelt zijn eerste wachtwoord in via de nieuwe link.
        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'MijnVeiligWachtwoord123!',
            'password_confirmation' => 'MijnVeiligWachtwoord123!',
        ]);

        $user->refresh();

        // De wachtwoordreset werd zonder validatiefouten verwerkt.
        $response->assertSessionHasNoErrors();

        // Controleer of het nieuwe wachtwoord is opgeslagen.
        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check(
                'MijnVeiligWachtwoord123!',
                $user->password
            )
        );

        // Controleer of de eerste accountactivatie is geregistreerd.
        $this->assertNotNull($user->password_activated_at);

        $response->assertSessionHasNoErrors();

        // Ook via deze weg wordt het account geactiveerd.
        $this->assertNotNull($user->password_activated_at);

        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check(
                'MijnVeiligWachtwoord123!',
                $user->password
            )
        );

        // Er wordt één verificatiemail verstuurd.
        Notification::assertSentToTimes(
            $user,
            \Illuminate\Auth\Notifications\VerifyEmail::class,
            1
        );
    }

    public function test_customer_cannot_reuse_password_activation_token(): void
    {
        Notification::fake();

        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $user = User::where('email', 'jan@demarkt.be')->firstOrFail();

        $token = \Illuminate\Support\Facades\Password::broker()
            ->createToken($user);

        // De klant voert de activatie uit zonder aangemeld te zijn.
        auth()->logout();

        $this->assertGuest();

        // Eerste gebruik van het token.
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'EersteWachtwoord123!',
            'password_confirmation' => 'EersteWachtwoord123!',
        ])->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check(
                'EersteWachtwoord123!',
                $user->password
            )
        );

        $this->assertNotNull($user->password_activated_at);

        // Het token mag na gebruik niet meer geldig zijn.
        $this->assertFalse(
            \Illuminate\Support\Facades\Password::broker()
                ->tokenExists($user, $token)
        );

        // Probeer hetzelfde token opnieuw te gebruiken.
        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'TweedeWachtwoord456!',
            'password_confirmation' => 'TweedeWachtwoord456!',
        ]);

        // Laravel moet het hergebruik weigeren.
        $response->assertSessionHasErrors('email');

        $user->refresh();

        // Het oorspronkelijke wachtwoord blijft behouden.
        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check(
                'EersteWachtwoord123!',
                $user->password
            )
        );

        $this->assertFalse(
            \Illuminate\Support\Facades\Hash::check(
                'TweedeWachtwoord456!',
                $user->password
            )
        );
    }

    public function test_customer_cannot_activate_account_with_expired_token(): void
    {
        Notification::fake();

        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $user = User::where('email', 'jan@demarkt.be')->firstOrFail();

        $token = \Illuminate\Support\Facades\Password::broker()
            ->createToken($user);

        // De klant is niet aangemeld.
        auth()->logout();

        $this->assertGuest();

        // Simuleer dat het token ouder is dan de ingestelde geldigheidsduur.
        $expirationMinutes = config('auth.passwords.users.expire', 60);

        $this->travel($expirationMinutes + 1)->minutes();

        try {
            $response = $this->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'NieuwWachtwoord123!',
                'password_confirmation' => 'NieuwWachtwoord123!',
            ]);

            // Laravel moet het verlopen token weigeren.
            $response->assertSessionHasErrors('email');

            $user->refresh();

            // Het wachtwoord mag niet gewijzigd zijn.
            $this->assertFalse(
                \Illuminate\Support\Facades\Hash::check(
                    'NieuwWachtwoord123!',
                    $user->password
                )
            );

            // De accountactivatie mag niet geregistreerd zijn.
            $this->assertNull($user->password_activated_at);

            // Er mag geen verificatiemail verstuurd zijn.
            Notification::assertNotSentTo(
                $user,
                \Illuminate\Auth\Notifications\VerifyEmail::class
            );
        } finally {
            $this->travelBack();
        }
    }

    public function test_changing_customer_email_requires_new_verification(): void
    {
        $admin = $this->createUserWithRole('admin');

        $role = Role::firstOrCreate(
            ['name' => 'customer'],
            ['display_name' => 'Klant']
        );

        $customer = Customer::create([
            'company_name' => 'Restaurant De Markt',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'billing_country' => 'BE',
            'delivery_country' => 'BE',
            'is_active' => true,
        ]);

        $activationDate = now()->subDays(5);

        $user = User::factory()->create([
            'name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'role_id' => $role->id,
            'customer_id' => $customer->id,
            'email_verified_at' => now(),
            'password_activated_at' => $activationDate,
            'password' => 'BestaandWachtwoord123!',
        ]);

        $originalPassword = $user->password;

        // Geert wijzigt het e-mailadres van de klant.
        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan.nieuw@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $customer->refresh();
        $user->refresh();

        // Beide e-mailadressen zijn gesynchroniseerd.
        $this->assertSame(
            'jan.nieuw@demarkt.be',
            $customer->email
        );

        $this->assertSame(
            'jan.nieuw@demarkt.be',
            $user->email
        );

        // Het nieuwe e-mailadres moet opnieuw geverifieerd worden.
        $this->assertNull($user->email_verified_at);

        // Het wachtwoord blijft behouden.
        $this->assertSame($originalPassword, $user->password);

        // Het oorspronkelijke activatietijdstip blijft behouden.
        $this->assertEquals(
            $activationDate->timestamp,
            $user->password_activated_at?->timestamp
        );
    }

    public function test_changing_activated_customer_email_sends_verification_notification(): void
    {
        Notification::fake();

        $admin = $this->createUserWithRole('admin');

        $role = Role::firstOrCreate(
            ['name' => 'customer'],
            ['display_name' => 'Klant']
        );

        $customer = Customer::create([
            'company_name' => 'Restaurant De Markt',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'billing_country' => 'BE',
            'delivery_country' => 'BE',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'role_id' => $role->id,
            'customer_id' => $customer->id,
            'email_verified_at' => now(),
            'password_activated_at' => now()->subDays(5),
        ]);

        // Geert wijzigt het e-mailadres van de klant.
        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan.nieuw@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $user->refresh();

        // Het nieuwe e-mailadres is opgeslagen.
        $this->assertSame('jan.nieuw@demarkt.be', $user->email);

        // Het nieuwe e-mailadres is nog niet geverifieerd.
        $this->assertFalse($user->hasVerifiedEmail());

        // Laravel heeft precies één verificatiemail verstuurd.
        Notification::assertSentToTimes(
            $user,
            \Illuminate\Auth\Notifications\VerifyEmail::class,
            1
        );

        // Geert wijzigt alleen de bedrijfsnaam.
        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer), [
                'company_name' => 'Restaurant De Markt BV',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan.nieuw@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        // Er mag geen tweede verificatiemail worden verstuurd.
        Notification::assertSentToTimes(
            $user,
            \Illuminate\Auth\Notifications\VerifyEmail::class,
            1
        );
    }

    public function test_changing_unactivated_customer_email_sends_new_invitation(): void
    {
        Notification::fake();

        $admin = $this->createUserWithRole('admin');

        // Geert maakt een nieuwe zakelijke klant aan.
        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $user = User::where('email', 'jan@demarkt.be')->firstOrFail();
        $customer = $user->customer;

        $this->assertNull($user->password_activated_at);

        // Bewaar het oorspronkelijke uitnodigingstoken.
        $originalInvitation = Notification::sent(
            $user,
            \App\Notifications\CustomerInvitation::class
        );

        $this->assertCount(1, $originalInvitation);

        $originalUrl = $originalInvitation[0]->toMail($user)->actionUrl;
        $originalToken = basename(parse_url($originalUrl, PHP_URL_PATH));

        $this->assertTrue(
            \Illuminate\Support\Facades\Password::broker()
                ->tokenExists($user, $originalToken)
        );

        // Geert corrigeert het e-mailadres.
        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan.peeters@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $user->refresh();
        $customer->refresh();

        // Het nieuwe e-mailadres is overal opgeslagen.
        $this->assertSame('jan.peeters@demarkt.be', $user->email);
        $this->assertSame('jan.peeters@demarkt.be', $customer->email);

        // Het account is nog niet geactiveerd.
        $this->assertNull($user->password_activated_at);
        $this->assertFalse($user->hasVerifiedEmail());

        // Controleer het oorspronkelijke token tegen het oude e-mailadres.
        // Zo bewijzen we dat het token daadwerkelijk verwijderd is,
        // en niet alleen ongeldig lijkt door de gewijzigde gebruikersmail.
        $originalUser = clone $user;
        $originalUser->email = 'jan@demarkt.be';

        $this->assertFalse(
            \Illuminate\Support\Facades\Password::broker()
                ->tokenExists($originalUser, $originalToken)
        );

        // Er zijn precies twee uitnodigingen verstuurd:
        // één bij de aanmaak en één na de e-mailwijziging.
        $invitations = Notification::sent(
            $user,
            \App\Notifications\CustomerInvitation::class
        );

        $this->assertCount(2, $invitations);

        // De tweede uitnodiging is gericht aan het nieuwe adres.
        $newInvitation = $invitations[1];

        // Controleer dat de uitnodiging naar het nieuwe e-mailadres gaat.
        $this->assertSame(
            'jan.peeters@demarkt.be',
            $user->email
        );

        // Controleer dat de notificatie effectief aan deze gebruiker is verstuurd.
        Notification::assertSentTo(
            $user,
            \App\Notifications\CustomerInvitation::class,
            function ($notification, $channels, $notifiable) {
                return $notifiable->email === 'jan.peeters@demarkt.be';
            }
        );

        $newUrl = $newInvitation->toMail($user)->actionUrl;
        $newToken = basename(parse_url($newUrl, PHP_URL_PATH));

        // De nieuwe activatielink bevat een geldig token.
        $this->assertTrue(
            \Illuminate\Support\Facades\Password::broker()
                ->tokenExists($user, $newToken)
        );

        // Er werd geen gewone verificatiemail verstuurd.
        Notification::assertNotSentTo(
            $user,
            \Illuminate\Auth\Notifications\VerifyEmail::class
        );
    }

    public function test_deactivated_customer_cannot_access_dashboard_after_password_activation(): void
    {
        Notification::fake();

        $admin = $this->createUserWithRole('admin');

        // Maak een nieuwe zakelijke klant aan.
        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'company_name' => 'Restaurant De Markt',
                'contact_name' => 'Jan Peeters',
                'email' => 'jan@demarkt.be',
                'billing_country' => 'BE',
                'delivery_country' => 'BE',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.customers.index'));

        $user = User::where('email', 'jan@demarkt.be')->firstOrFail();
        $customer = $user->customer;

        // Bewaar het uitnodigingstoken.
        $invitations = Notification::sent(
            $user,
            \App\Notifications\CustomerInvitation::class
        );

        $this->assertCount(1, $invitations);

        $invitationUrl = $invitations[0]->toMail($user)->actionUrl;

        $token = basename(
            parse_url($invitationUrl, PHP_URL_PATH)
        );

        // Geert deactiveert de klant voordat het account geactiveerd is.
        $customer->update([
            'is_active' => false,
        ]);

        $this->assertFalse((bool) $customer->fresh()->is_active);

        // Meld de beheerder af voordat de klant zijn wachtwoord instelt.
        auth()->logout();

        $this->assertGuest();

        // De klant stelt zijn wachtwoord in via de uitnodigingslink.
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'jan@demarkt.be',
            'password' => 'NieuwWachtwoord123!',
            'password_confirmation' => 'NieuwWachtwoord123!',
        ]);

        // Controleer dat de klant niet kan inloggen.
        $this->post(route('login.store'), [
            'email' => 'jan@demarkt.be',
            'password' => 'NieuwWachtwoord123!',
        ]);

        $this->assertGuest();

        // Een gedeactiveerde klant mag het dashboard niet bereiken.
        $this->get(route('customer.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_deactivated_customer_is_logged_out_during_active_session(): void
    {
        $customerRole = Role::firstOrCreate(
            ['name' => 'customer'],
            ['display_name' => 'Klant']
        );

        $customer = Customer::create([
            'company_name' => 'Restaurant De Markt',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'billing_country' => 'BE',
            'delivery_country' => 'BE',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'role_id' => $customerRole->id,
            'customer_id' => $customer->id,
            'email_verified_at' => now(),
            'password_activated_at' => now(),
        ]);

        // De klant is aangemeld en heeft toegang.
        $this->actingAs($user)
            ->get(route('customer.dashboard'))
            ->assertOk();

        $this->assertAuthenticatedAs($user);

        // Geert deactiveert de klant terwijl die aangemeld is.
        $customer->update([
            'is_active' => false,
        ]);

        // Bij de volgende aanvraag moet de middleware ingrijpen.
        $this->get(route('customer.dashboard'))
            ->assertRedirect(route('login'));

        // De klant mag niet langer aangemeld zijn.
        $this->assertGuest();

        // Ook een volgende poging om het dashboard te openen
        // moet naar de loginpagina leiden.
        $this->get(route('customer.dashboard'))
            ->assertRedirect(route('login'));
    }
}