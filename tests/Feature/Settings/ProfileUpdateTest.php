<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('profile.edit'));

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete(route('profile.destroy'), [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->delete(route('profile.destroy'), [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->fresh());
    }

    public function test_customer_cannot_update_own_profile_information(): void
    {
        $role = \App\Models\Role::firstOrCreate(
            ['name' => 'customer'],
            ['display_name' => 'Klant']
        );

        $customer = \App\Models\Customer::create([
            'company_name' => 'Restaurant De Markt',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'is_active' => true,
        ]);

        $user = \App\Models\User::factory()->create([
            'name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'role_id' => $role->id,
            'customer_id' => $customer->id,
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Pieter Janssens',
                'email' => 'pieter@demarkt.be',
            ])
            ->assertForbidden();

        // De gebruikersgegevens blijven ongewijzigd.
        $user->refresh();

        $this->assertSame('Jan Peeters', $user->name);
        $this->assertSame('jan@demarkt.be', $user->email);

        // Ook de bedrijfsgegevens blijven ongewijzigd.
        $customer->refresh();

        $this->assertSame('Jan Peeters', $customer->contact_name);
        $this->assertSame('jan@demarkt.be', $customer->email);
    }

    public function test_customer_cannot_delete_own_account(): void
    {
        $role = \App\Models\Role::firstOrCreate(
            ['name' => 'customer'],
            ['display_name' => 'Klant']
        );

        $customer = \App\Models\Customer::create([
            'company_name' => 'Restaurant De Markt',
            'contact_name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'is_active' => true,
        ]);

        $user = \App\Models\User::factory()->create([
            'name' => 'Jan Peeters',
            'email' => 'jan@demarkt.be',
            'role_id' => $role->id,
            'customer_id' => $customer->id,
        ]);

        $this->actingAs($user)
            ->delete(route('profile.destroy'), [
                'password' => 'password',
            ])
            ->assertForbidden();

        // Het gebruikersaccount bestaat nog.
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'customer_id' => $customer->id,
        ]);

        // Ook de zakelijke klant bestaat nog.
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'is_active' => true,
        ]);

        // De gebruiker blijft ingelogd.
        $this->assertAuthenticatedAs($user);
    }
}
