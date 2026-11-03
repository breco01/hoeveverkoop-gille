<?php

namespace Tests\Feature\Admin;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockValidationTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(
            ['name' => 'admin'],
            ['display_name' => 'Admin']
        );

        $this->admin = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->admin->role()->associate($role);
        $this->admin->save();

        $category = ProductCategory::query()->create([
            'name' => 'Aardappelen',
            'slug' => 'aardappelen',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->product = Product::query()->create([
            'product_category_id' => $category->id,
            'name' => 'Bintje',
            'slug' => 'bintje',
            'sku' => 'BINTJE-001',
            'unit' => 'kg',
            'unit_quantity' => '1.000',
            'stock_unit' => 'package',
            'price' => '2.50',
            'sort_order' => 0,
            'is_active' => true,
        ]);
    }

    public function test_invalid_stock_quantities_are_rejected(): void
    {
        $invalidQuantities = [
            '-10',
            '2.5',
            'abc',
            '',
        ];

        foreach ($invalidQuantities as $quantity) {
            $response = $this
                ->actingAs($this->admin)
                ->from('/admin/stock/' . $this->product->id)
                ->patch('/admin/stock/' . $this->product->id, [
                    'type' => 'addition',
                    'quantity' => $quantity,
                    'reason' => 'Ongeldige testhoeveelheid',
                ]);

            $response->assertSessionHasErrors('quantity');
        }

        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('product_stocks', 0);
    }

    public function test_bulk_products_accept_decimal_stock_quantities(): void
    {
        $this->product->update([
            'name' => 'Bintje Bulk',
            'stock_unit' => 'kg',
        ]);

        $this->actingAs($this->admin)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'addition',
                'quantity' => '12.5',
                'reason' => 'Bulkvoorraad toevoegen',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'quantity' => 12.5,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'type' => 'addition',
            'quantity_change' => 12.5,
        ]);
    }

    public function test_adding_zero_stock_is_rejected(): void
    {
        $response = $this
            ->actingAs($this->admin)
            ->from('/admin/stock/' . $this->product->id)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'addition',
                'quantity' => '0',
                'reason' => 'Test nulhoeveelheid',
            ]);

        $response->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('product_stocks', 0);
    }

    public function test_negative_minimum_stock_is_rejected(): void
    {
        $response = $this
            ->actingAs($this->admin)
            ->from('/admin/stock/' . $this->product->id)
            ->patch('/admin/stock/' . $this->product->id . '/minimum', [
                'minimum_quantity' => '-5',
            ]);

        $response->assertSessionHasErrors('minimum_quantity');

        $this->assertDatabaseCount('product_stocks', 0);
    }

    public function test_customer_cannot_modify_stock(): void
    {
        $role = Role::firstOrCreate(
            ['name' => 'customer'],
            ['display_name' => 'Customer']
        );

        $customerUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $customerUser->role()->associate($role);
        $customerUser->save();

        // Maak een actief klantenrecord aan.
        $customer = Customer::create([
            'company_name' => 'Testbedrijf',
            'contact_name' => $customerUser->name,
            'email' => $customerUser->email,
            'is_active' => true,
        ]);

        // Koppel het klantenrecord aan de gebruiker.
        $customerUser->customer()->associate($customer);
        $customerUser->save();

        // Een actieve klant mag geen voorraad wijzigen.
        $this->actingAs($customerUser)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'addition',
                'quantity' => '100',
                'reason' => 'Onbevoegde voorraadwijziging',
            ])
            ->assertForbidden();

        // Er mogen geen voorraadwijzigingen plaatsvinden.
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('product_stocks', 0);
    }

    public function test_admin_can_add_stock(): void
    {
        $this->actingAs($this->admin)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'addition',
                'quantity' => '150',
                'reason' => 'Nieuwe levering aardappelen',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'quantity' => 150,
            'reserved_quantity' => 0,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'user_id' => $this->admin->id,
            'type' => 'addition',
            'quantity_change' => 150,
            'quantity_before' => 0,
            'quantity_after' => 150,
            'reason' => 'Nieuwe levering aardappelen',
        ]);

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_multiple_stock_additions_are_accumulated(): void
    {
        $this->actingAs($this->admin);

        $this->patch('/admin/stock/' . $this->product->id, [
            'type' => 'addition',
            'quantity' => '100',
            'reason' => 'Eerste levering',
        ])->assertSessionHasNoErrors();

        $this->patch('/admin/stock/' . $this->product->id, [
            'type' => 'addition',
            'quantity' => '50',
            'reason' => 'Tweede levering',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'quantity' => 150,
            'reserved_quantity' => 0,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'type' => 'addition',
            'quantity_change' => 50,
            'quantity_before' => 100,
            'quantity_after' => 150,
            'reason' => 'Tweede levering',
        ]);

        $this->assertDatabaseCount('product_stocks', 1);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_admin_can_remove_available_stock(): void
    {
        $stockService = app(\App\Services\StockService::class);

        // Begin met 150 kg fysieke voorraad.
        $stockService->addStock($this->product, '150');

        $this->actingAs($this->admin)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'removal',
                'quantity' => '50',
                'reason' => 'Beschadigde aardappelen',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Er moet 100 kg overblijven.
        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'quantity' => 100,
            'reserved_quantity' => 0,
        ]);

        // De vermindering moet correct geregistreerd zijn.
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'user_id' => $this->admin->id,
            'type' => 'removal',
            'quantity_change' => -50,
            'quantity_before' => 150,
            'quantity_after' => 100,
            'reason' => 'Beschadigde aardappelen',
        ]);

        // Eén toevoeging en één vermindering.
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_admin_cannot_remove_reserved_stock(): void
    {
        $stockService = app(\App\Services\StockService::class);

        // Begin met 150 kg fysieke voorraad.
        $stockService->addStock($this->product, '150');

        // Reserveer 100 kg voor bestaande bestellingen.
        $stockService->reserveStock($this->product, '100');

        // Er is nog slechts 50 kg beschikbaar.
        // Probeer toch 75 kg te verwijderen.
        $this->actingAs($this->admin)
            ->from('/admin/stock/' . $this->product->id)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'removal',
                'quantity' => '75',
                'reason' => 'Test - gereserveerde voorraad verwijderen',
            ])
            ->assertSessionHasErrors('quantity');

        // De voorraad moet ongewijzigd blijven.
        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'quantity' => 150,
            'reserved_quantity' => 100,
        ]);

        // Er mag geen extra voorraadbeweging zijn aangemaakt.
        // Alleen de toevoeging en reservering mogen bestaan.
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_admin_can_correct_stock(): void
    {
        $stockService = app(\App\Services\StockService::class);

        // Begin met 150 kg fysieke voorraad.
        $stockService->addStock($this->product, '150');

        // Corrigeer de fysieke voorraad naar 125 kg.
        $this->actingAs($this->admin)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'correction',
                'quantity' => '125',
                'reason' => 'Inventarisatie - werkelijke voorraad 125 kg',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // De nieuwe voorraad moet exact 125 kg bedragen.
        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'quantity' => 125,
            'reserved_quantity' => 0,
        ]);

        // De historiek moet het verschil van -25 kg registreren.
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'user_id' => $this->admin->id,
            'type' => 'correction',
            'quantity_change' => -25,
            'quantity_before' => 150,
            'quantity_after' => 125,
            'reason' => 'Inventarisatie - werkelijke voorraad 125 kg',
        ]);

        // Eén toevoeging en één correctie.
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_admin_can_correct_stock_to_zero(): void
    {
        $stockService = app(\App\Services\StockService::class);

        // Begin met 100 kg fysieke voorraad.
        $stockService->addStock($this->product, '100');

        // Corrigeer de voorraad naar nul.
        $this->actingAs($this->admin)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'correction',
                'quantity' => '0',
                'reason' => 'Inventarisatie - voorraad volledig uitgeput',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // De fysieke voorraad moet nul bedragen.
        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'quantity' => 0,
            'reserved_quantity' => 0,
        ]);

        // De historiek registreert een correctie van -100 kg.
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'type' => 'correction',
            'quantity_change' => -100,
            'quantity_before' => 100,
            'quantity_after' => 0,
        ]);

        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_admin_cannot_correct_stock_below_reserved_quantity(): void
    {
        $stockService = app(\App\Services\StockService::class);

        // Begin met 150 kg fysieke voorraad.
        $stockService->addStock($this->product, '150');

        // Reserveer 100 kg voor bestaande bestellingen.
        $stockService->reserveStock($this->product, '100');

        // Probeer de fysieke voorraad te corrigeren naar 75 kg.
        $this->actingAs($this->admin)
            ->from('/admin/stock/' . $this->product->id)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'correction',
                'quantity' => '75',
                'reason' => 'Inventarisatie - onvoldoende fysieke voorraad',
            ])
            ->assertSessionHasErrors('quantity');

        // De fysieke en gereserveerde voorraad blijven ongewijzigd.
        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'quantity' => 150,
            'reserved_quantity' => 100,
        ]);

        // Alleen de toevoeging en reservering mogen geregistreerd zijn.
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_admin_can_set_minimum_stock(): void
    {
        $this->actingAs($this->admin)
            ->patch('/admin/stock/' . $this->product->id . '/minimum', [
                'minimum_quantity' => '50',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'quantity' => 0,
            'reserved_quantity' => 0,
            'minimum_quantity' => 50,
        ]);

        // Een minimumvoorraad instellen is geen fysieke voorraadbeweging.
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_admin_can_update_existing_minimum_stock(): void
    {
        $this->actingAs($this->admin);

        // Stel de minimumvoorraad eerst in op 50 kg.
        $this->patch('/admin/stock/' . $this->product->id . '/minimum', [
            'minimum_quantity' => '50',
        ])->assertSessionHasNoErrors();

        // Wijzig de minimumvoorraad naar 100 kg.
        $this->patch('/admin/stock/' . $this->product->id . '/minimum', [
            'minimum_quantity' => '100',
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'minimum_quantity' => 100,
        ]);

        // Er mag slechts één voorraadrecord bestaan.
        $this->assertDatabaseCount('product_stocks', 1);

        // Een wijziging van de minimumvoorraad is geen voorraadbeweging.
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_admin_can_set_minimum_stock_to_zero(): void
    {
        $this->actingAs($this->admin);

        // Stel eerst een minimumvoorraad in.
        $this->patch('/admin/stock/' . $this->product->id . '/minimum', [
            'minimum_quantity' => '50',
        ])->assertSessionHasNoErrors();

        // Schakel de minimumvoorraad uit door deze op nul te zetten.
        $this->patch('/admin/stock/' . $this->product->id . '/minimum', [
            'minimum_quantity' => '0',
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'minimum_quantity' => 0,
        ]);

        $this->assertDatabaseCount('product_stocks', 1);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_system_admin_can_modify_stock(): void
    {
        $role = Role::firstOrCreate(
            ['name' => 'system_admin'],
            ['display_name' => 'System Admin']
        );

        $systemAdmin = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $systemAdmin->role()->associate($role);
        $systemAdmin->save();

        $this->actingAs($systemAdmin)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'addition',
                'quantity' => '100',
                'reason' => 'Voorraadwijziging door systeembeheerder',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'quantity' => 100,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'user_id' => $systemAdmin->id,
            'type' => 'addition',
            'quantity_change' => 100,
        ]);

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_driver_cannot_modify_stock(): void
    {
        $role = Role::firstOrCreate(
            ['name' => 'driver'],
            ['display_name' => 'Driver']
        );

        $driver = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $driver->role()->associate($role);
        $driver->save();

        $this->actingAs($driver)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'addition',
                'quantity' => '100',
                'reason' => 'Onbevoegde voorraadwijziging',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('product_stocks', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_guest_cannot_modify_stock(): void
    {
        $this->patch('/admin/stock/' . $this->product->id, [
            'type' => 'addition',
            'quantity' => '100',
            'reason' => 'Onbevoegde voorraadwijziging',
        ])
            ->assertRedirect('/login');

        $this->assertDatabaseCount('product_stocks', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_user_without_role_cannot_modify_stock(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->patch('/admin/stock/' . $this->product->id, [
                'type' => 'addition',
                'quantity' => '100',
                'reason' => 'Onbevoegde voorraadwijziging',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('product_stocks', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }
}
