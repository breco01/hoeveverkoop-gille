<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function attachActiveCustomer(User $user): void
    {
        $customer = Customer::create([
            'company_name' => 'Testbedrijf ' . $user->id,
            'contact_name' => $user->name,
            'email' => $user->email,
            'is_active' => true,
        ]);

        $user->customer()->associate($customer);
        $user->save();
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public static function dashboardRedirectProvider(): array
    {
        return [
            'customer' => ['customer', 'customer.dashboard'],
            'admin' => ['admin', 'admin.dashboard'],
            'driver' => ['driver', 'driver.dashboard'],
            'system admin' => ['system_admin', 'system.dashboard'],
        ];
    }

    #[DataProvider('dashboardRedirectProvider')]
    public function test_users_are_redirected_to_their_own_dashboard(
        string $roleName,
        string $expectedRoute
    ): void {
        $role = Role::create([
            'name' => $roleName,
            'display_name' => ucfirst($roleName),
        ]);

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $user->role()->associate($role);
        $user->save();

        if ($roleName === 'customer') {
            $this->attachActiveCustomer($user);
        }

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route($expectedRoute));
    }

    public function test_users_without_a_role_are_forbidden(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_unverified_users_cannot_access_the_dashboard(): void
    {
        $role = Role::create([
            'name' => 'customer',
            'display_name' => 'Klant',
        ]);

        $user = User::factory()->unverified()->create();

        $user->role()->associate($role);
        $user->save();

        $this->attachActiveCustomer($user);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }
}
