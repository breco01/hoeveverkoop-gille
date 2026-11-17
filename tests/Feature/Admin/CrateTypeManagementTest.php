<?php

namespace Tests\Feature\Admin;

use App\Models\CrateType;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CrateTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            [
                'display_name' => ucfirst(
                    str_replace('_', ' ', $roleName)
                ),
            ]
        );

        $user = User::factory()->create([
            'role_id' => $role->id,
            'email_verified_at' => now(),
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

    private function createCrateType(
        array $attributes = []
    ): CrateType {
        return CrateType::create(array_merge([
            'name' => 'Blauw T',
            'deposit_cents' => 90,
            'is_active' => true,
        ], $attributes));
    }

    private function createProduct(CrateType $crateType): Product
    {
        $category = ProductCategory::create([
            'name' => 'Aardappelen',
            'slug' => 'aardappelen',
            'description' => 'Verse aardappelen',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        return Product::create([
            'product_category_id' => $category->id,
            'crate_type_id' => $crateType->id,
            'name' => 'Bintje 10 kg',
            'slug' => 'bintje-10-kg',
            'sku' => 'AARD-BIN-10',
            'description' => 'Verse Bintje-aardappelen',
            'unit' => 'kg',
            'stock_unit' => 'package',
            'unit_quantity' => 10,
            'packages_per_crate' => 1,
            'kg_per_crate' => null,
            'price' => 8.50,
            'sort_order' => 0,
            'is_active' => true,
        ]);
    }

    private function validCrateTypeData(
        array $overrides = []
    ): array {
        return array_merge([
            'name' => 'Groen 300',
            'deposit' => '3.86',
            'is_active' => true,
        ], $overrides);
    }

    // ---------------------------------------------------------
    // TOEGANGSRECHTEN
    // ---------------------------------------------------------

    public function test_admin_can_access_crate_type_management(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.crate-types.index'))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/crate-types/index')
                    ->has('crateTypes')
            );

        $this->get(route('admin.crate-types.create'))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/crate-types/create')
            );
    }

    public function test_system_admin_can_access_crate_type_management(): void
    {
        $systemAdmin = $this->createUserWithRole(
            'system_admin'
        );

        $this->actingAs($systemAdmin)
            ->get(route('admin.crate-types.index'))
            ->assertOk();

        $this->get(route('admin.crate-types.create'))
            ->assertOk();
    }

    public static function unauthorizedRoleProvider(): array
    {
        return [
            'customer' => ['customer'],
            'driver' => ['driver'],
        ];
    }

    #[DataProvider('unauthorizedRoleProvider')]
    public function test_unauthorized_roles_cannot_manage_crate_types(
        string $roleName
    ): void {
        $user = $this->createUserWithRole($roleName);
        $crateType = $this->createCrateType();

        $this->actingAs($user);

        $this->get(route('admin.crate-types.index'))
            ->assertForbidden();

        $this->get(route('admin.crate-types.create'))
            ->assertForbidden();

        $this->get(
            route('admin.crate-types.edit', $crateType)
        )->assertForbidden();

        $this->post(
            route('admin.crate-types.store'),
            $this->validCrateTypeData()
        )->assertForbidden();

        $this->put(
            route('admin.crate-types.update', $crateType),
            $this->validCrateTypeData()
        )->assertForbidden();

        $this->delete(
            route('admin.crate-types.destroy', $crateType)
        )->assertForbidden();

        $this->assertSame(1, CrateType::count());
        $this->assertDatabaseHas('crate_types', [
            'id' => $crateType->id,
            'name' => 'Blauw T',
        ]);
    }

    public function test_guest_cannot_access_crate_type_management(): void
    {
        $crateType = $this->createCrateType();

        $this->get(route('admin.crate-types.index'))
            ->assertRedirect(route('login'));

        $this->get(route('admin.crate-types.create'))
            ->assertRedirect(route('login'));

        $this->get(
            route('admin.crate-types.edit', $crateType)
        )->assertRedirect(route('login'));

        $this->post(
            route('admin.crate-types.store'),
            $this->validCrateTypeData()
        )->assertRedirect(route('login'));

        $this->put(
            route('admin.crate-types.update', $crateType),
            $this->validCrateTypeData()
        )->assertRedirect(route('login'));

        $this->delete(
            route('admin.crate-types.destroy', $crateType)
        )->assertRedirect(route('login'));
    }

    // ---------------------------------------------------------
    // OVERZICHT EN GEKOPPELDE PRODUCTEN
    // ---------------------------------------------------------

    public function test_index_shows_crate_types_with_product_counts(): void
    {
        $admin = $this->createUserWithRole('admin');
        $crateType = $this->createCrateType();

        $this->createProduct($crateType);

        $this->actingAs($admin)
            ->get(route('admin.crate-types.index'))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/crate-types/index')
                    ->has('crateTypes', 1)
                    ->where('crateTypes.0.name', 'Blauw T')
                    ->where('crateTypes.0.deposit_cents', 90)
                    ->where('crateTypes.0.products_count', 1)
            );
    }

    public function test_edit_shows_linked_products_with_images(): void
    {
        $admin = $this->createUserWithRole('admin');
        $crateType = $this->createCrateType();
        $product = $this->createProduct($crateType);

        $product->update([
            'image_path' => 'products/bintje.jpg',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.crate-types.edit', $crateType))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/crate-types/edit')
                    ->where('crateType.id', $crateType->id)
                    ->where('crateType.products_count', 1)
                    ->has('products', 1)
                    ->where('products.0.id', $product->id)
                    ->where('products.0.name', 'Bintje 10 kg')
                    ->where(
                        'products.0.image_url',
                        asset('storage/products/bintje.jpg')
                    )
                    ->where('products.0.is_active', true)
            );
    }

    // ---------------------------------------------------------
    // BAKTYPES AANMAKEN
    // ---------------------------------------------------------

    public function test_admin_can_create_crate_type(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(
                route('admin.crate-types.store'),
                $this->validCrateTypeData()
            )
            ->assertRedirect(route('admin.crate-types.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('crate_types', [
            'name' => 'Groen 300',
            'deposit_cents' => 386,
            'is_active' => true,
        ]);
    }

    public function test_system_admin_can_create_crate_type(): void
    {
        $systemAdmin = $this->createUserWithRole(
            'system_admin'
        );

        $this->actingAs($systemAdmin)
            ->post(
                route('admin.crate-types.store'),
                $this->validCrateTypeData()
            )
            ->assertRedirect(route('admin.crate-types.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, CrateType::count());
    }

    public function test_deposit_is_stored_in_eurocents(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(
                route('admin.crate-types.store'),
                $this->validCrateTypeData([
                    'deposit' => '0.90',
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('crate_types', [
            'name' => 'Groen 300',
            'deposit_cents' => 90,
        ]);
    }

    public function test_admin_can_create_inactive_crate_type(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(
                route('admin.crate-types.store'),
                $this->validCrateTypeData([
                    'is_active' => false,
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('crate_types', [
            'name' => 'Groen 300',
            'is_active' => false,
        ]);
    }

    // ---------------------------------------------------------
    // BAKTYPES BEWERKEN
    // ---------------------------------------------------------

    public function test_admin_can_update_crate_type(): void
    {
        $admin = $this->createUserWithRole('admin');
        $crateType = $this->createCrateType();

        $this->actingAs($admin)
            ->put(
                route('admin.crate-types.update', $crateType),
                $this->validCrateTypeData([
                    'name' => 'Blauw T nieuw',
                    'deposit' => '1.25',
                ])
            )
            ->assertRedirect(route('admin.crate-types.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('crate_types', [
            'id' => $crateType->id,
            'name' => 'Blauw T nieuw',
            'deposit_cents' => 125,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_deactivate_crate_type(): void
    {
        $admin = $this->createUserWithRole('admin');
        $crateType = $this->createCrateType();

        $this->createProduct($crateType);

        $this->actingAs($admin)
            ->put(
                route('admin.crate-types.update', $crateType),
                $this->validCrateTypeData([
                    'name' => $crateType->name,
                    'deposit' => '0.90',
                    'is_active' => false,
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('crate_types', [
            'id' => $crateType->id,
            'is_active' => false,
        ]);

        $this->assertSame(1, $crateType->products()->count());
    }

    public function test_admin_can_reactivate_crate_type(): void
    {
        $admin = $this->createUserWithRole('admin');

        $crateType = $this->createCrateType([
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->put(
                route('admin.crate-types.update', $crateType),
                $this->validCrateTypeData([
                    'name' => $crateType->name,
                    'deposit' => '0.90',
                    'is_active' => true,
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('crate_types', [
            'id' => $crateType->id,
            'is_active' => true,
        ]);
    }

    // ---------------------------------------------------------
    // VALIDATIE
    // ---------------------------------------------------------

    public function test_required_fields_are_validated(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.crate-types.store'), [])
            ->assertSessionHasErrors([
                'name',
                'deposit',
                'is_active',
            ]);

        $this->assertSame(0, CrateType::count());
    }

    public function test_duplicate_crate_type_name_is_rejected(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->createCrateType([
            'name' => 'Groen 300',
        ]);

        $this->actingAs($admin)
            ->post(
                route('admin.crate-types.store'),
                $this->validCrateTypeData()
            )
            ->assertSessionHasErrors('name');

        $this->assertSame(1, CrateType::count());
    }

    public function test_negative_deposit_is_rejected(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(
                route('admin.crate-types.store'),
                $this->validCrateTypeData([
                    'deposit' => '-1.00',
                ])
            )
            ->assertSessionHasErrors('deposit');

        $this->assertSame(0, CrateType::count());
    }

    public function test_deposit_with_more_than_two_decimals_is_rejected(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(
                route('admin.crate-types.store'),
                $this->validCrateTypeData([
                    'deposit' => '3.865',
                ])
            )
            ->assertSessionHasErrors('deposit');

        $this->assertSame(0, CrateType::count());
    }

    // ---------------------------------------------------------
    // BAKTYPES VERWIJDEREN
    // ---------------------------------------------------------

    public function test_admin_can_delete_unused_crate_type(): void
    {
        $admin = $this->createUserWithRole('admin');
        $crateType = $this->createCrateType();

        $this->actingAs($admin)
            ->delete(
                route('admin.crate-types.destroy', $crateType)
            )
            ->assertRedirect(route('admin.crate-types.index'));

        $this->assertDatabaseMissing('crate_types', [
            'id' => $crateType->id,
        ]);
    }

    public function test_admin_cannot_delete_crate_type_with_products(): void
    {
        $admin = $this->createUserWithRole('admin');
        $crateType = $this->createCrateType();
        $product = $this->createProduct($crateType);

        $this->actingAs($admin)
            ->delete(
                route('admin.crate-types.destroy', $crateType)
            )
            ->assertRedirect(route('admin.crate-types.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('crate_types', [
            'id' => $crateType->id,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'crate_type_id' => $crateType->id,
        ]);
    }
}
