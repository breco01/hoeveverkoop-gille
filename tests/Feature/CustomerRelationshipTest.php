<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_have_multiple_users(): void
    {
        $customer = Customer::create([
            'company_name' => 'Testbedrijf BV',
            'contact_name' => 'Jan Peeters',
        ]);

        $firstUser = User::factory()->create([
            'customer_id' => $customer->id,
        ]);

        $secondUser = User::factory()->create([
            'customer_id' => $customer->id,
        ]);

        $this->assertCount(2, $customer->users);
        $this->assertTrue(
            $customer->users->contains($firstUser)
        );
        $this->assertTrue(
            $customer->users->contains($secondUser)
        );
    }

    public function test_user_belongs_to_a_customer(): void
    {
        $customer = Customer::create([
            'company_name' => 'Hoevewinkel Test',
            'contact_name' => 'Marie Janssens',
        ]);

        $user = User::factory()->create([
            'customer_id' => $customer->id,
        ]);

        $this->assertTrue(
            $user->customer->is($customer)
        );
    }

    public function test_user_can_exist_without_customer(): void
    {
        $user = User::factory()->create([
            'customer_id' => null,
        ]);

        $this->assertNull($user->customer);
    }

    public function test_customer_is_active_by_default(): void
    {
        $customer = Customer::create([
            'company_name' => 'Actieve Klant BV',
            'contact_name' => 'Pieter Willems',
        ]);

        $this->assertTrue($customer->fresh()->is_active);
    }

    public function test_customer_with_users_cannot_be_deleted(): void
    {
        $customer = Customer::create([
            'company_name' => 'Bestaande Klant BV',
            'contact_name' => 'Els Vermeulen',
        ]);

        User::factory()->create([
            'customer_id' => $customer->id,
        ]);

        $this->expectException(
            \Illuminate\Database\QueryException::class
        );

        $customer->delete();
    }
}