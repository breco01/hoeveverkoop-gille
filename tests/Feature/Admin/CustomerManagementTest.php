<?php

namespace Tests\Feature\Admin;

use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['display_name' => ucfirst(str_replace('_', ' ', $roleName))]
        );

        return User::factory()->create([
            'role_id' => $role->id,
        ]);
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
}