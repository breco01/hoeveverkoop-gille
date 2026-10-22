<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['display_name' => ucfirst($roleName)]
        );

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $user->role()->associate($role);
        $user->save();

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

    public static function roleAccessProvider(): array
    {
        return [
            'customer - customer portal' => ['customer', '/customer', 200],
            'customer - admin portal' => ['customer', '/admin', 403],
            'customer - driver portal' => ['customer', '/driver', 403],
            'customer - system portal' => ['customer', '/system', 403],

            'admin - customer portal' => ['admin', '/customer', 403],
            'admin - admin portal' => ['admin', '/admin', 200],
            'admin - driver portal' => ['admin', '/driver', 403],
            'admin - system portal' => ['admin', '/system', 403],

            'driver - customer portal' => ['driver', '/customer', 403],
            'driver - admin portal' => ['driver', '/admin', 403],
            'driver - driver portal' => ['driver', '/driver', 200],
            'driver - system portal' => ['driver', '/system', 403],

            'system admin - customer portal' => ['system_admin', '/customer', 403],
            'system admin - admin portal' => ['system_admin', '/admin', 200],
            'system admin - driver portal' => ['system_admin', '/driver', 403],
            'system admin - system portal' => ['system_admin', '/system', 200],
        ];
    }

    #[DataProvider('roleAccessProvider')]
    public function test_role_based_access(
        string $role,
        string $url,
        int $expectedStatus
    ): void {
        $user = $this->createUserWithRole($role);

        $this->actingAs($user)
            ->get($url)
            ->assertStatus($expectedStatus);
    }

    public function test_guest_cannot_access_protected_portals(): void
    {
        foreach (['/customer', '/admin', '/driver', '/system'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_user_without_role_cannot_access_portals(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user);

        foreach (['/customer', '/admin', '/driver', '/system'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public static function inertiaDashboardProvider(): array
    {
        return [
            'customer dashboard' => [
                'customer',
                '/customer',
                'customer/dashboard',
            ],
            'admin dashboard' => [
                'admin',
                '/admin',
                'admin/dashboard',
            ],
            'driver dashboard' => [
                'driver',
                '/driver',
                'driver/dashboard',
            ],
            'system dashboard' => [
                'system_admin',
                '/system',
                'system/dashboard',
            ],
            'system admin accessing admin dashboard' => [
                'system_admin',
                '/admin',
                'admin/dashboard',
            ],
        ];
    }

    #[DataProvider('inertiaDashboardProvider')]
    public function test_portals_render_the_correct_inertia_component(
        string $role,
        string $url,
        string $component
    ): void {
        $user = $this->createUserWithRole($role);

        $this->actingAs($user)
            ->get($url)
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component($component)
            );
    }

}
