<?php

namespace Tests\Feature\Admin;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use App\Models\CrateType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductManagementTest extends TestCase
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

    private function createCategory(array $attributes = []): ProductCategory
    {
        return ProductCategory::create(array_merge([
            'name' => 'Aardappelen',
            'slug' => 'aardappelen',
            'description' => 'Verse aardappelen',
            'sort_order' => 0,
            'is_active' => true,
        ], $attributes));
    }

    private function createCrateType(): CrateType
    {
        return CrateType::query()->firstOrCreate(
            ['name' => 'Blauw T'],
            [
                'deposit_cents' => 90,
                'is_active' => true,
            ]
        );
    }

    private function createProduct(
        ProductCategory $category,
        array $attributes = []
    ): Product {
        $crateType = $this->createCrateType();

        return Product::create(array_merge([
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
        ], $attributes));
    }

    private function validProductData(
        ProductCategory $category,
        array $overrides = []
    ): array {
        $crateType = $this->createCrateType();

        return array_merge([
            'product_category_id' => $category->id,
            'crate_type_id' => $crateType->id,
            'name' => 'Charlotte 5 kg',
            'sku' => 'AARD-CHA-05',
            'description' => 'Verse Charlotte-aardappelen',
            'unit' => 'kg',
            'stock_unit' => 'package',
            'unit_quantity' => 5,
            'packages_per_crate' => 1,
            'kg_per_crate' => null,
            'price' => 6.50,
            'is_active' => true,
        ], $overrides);
    }

    // ---------------------------------------------------------
    // TOEGANGSRECHTEN
    // ---------------------------------------------------------

    public function test_admin_can_access_product_management(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/products/index')
            );

        $this->get(route('admin.products.create'))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/products/create')
            );
    }

    public function test_system_admin_can_access_product_management(): void
    {
        $systemAdmin = $this->createUserWithRole('system_admin');

        $this->actingAs($systemAdmin)
            ->get(route('admin.products.index'))
            ->assertOk();

        $this->get(route('admin.product-categories.index'))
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
    public function test_unauthorized_roles_cannot_manage_products(
        string $roleName
    ): void {
        $user = $this->createUserWithRole($roleName);
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        $this->actingAs($user);

        $this->get(route('admin.products.index'))
            ->assertForbidden();

        $this->get(route('admin.products.create'))
            ->assertForbidden();

        $this->get(route('admin.products.edit', $product))
            ->assertForbidden();

        $this->put(route('admin.products.reorder'), [
            'product_ids' => [$product->id],
        ])->assertForbidden();

        $this->post(
            route('admin.products.store'),
            $this->validProductData($category)
        )->assertForbidden();

        $this->put(
            route('admin.products.update', $product),
            $this->validProductData($category)
        )->assertForbidden();

        $this->get(route('admin.product-categories.index'))
            ->assertForbidden();

        $this->get(route('admin.product-categories.create'))
            ->assertForbidden();

        $this->get(route('admin.product-categories.edit', $category))
            ->assertForbidden();

        $this->post(route('admin.product-categories.store'), [
            'name' => 'Ongeoorloofde categorie',
            'sort_order' => 0,
            'is_active' => true,
        ])->assertForbidden();

        $this->put(
            route('admin.product-categories.update', $category),
            [
                'name' => 'Ongeoorloofde wijziging',
                'sort_order' => 0,
                'is_active' => false,
            ]
        )->assertForbidden();

        $this->assertSame(1, Product::count());
        $this->assertSame(1, ProductCategory::count());
    }

    public function test_guest_cannot_access_product_management(): void
    {
        $this->get(route('admin.products.index'))
            ->assertRedirect(route('login'));

        $this->get(route('admin.product-categories.index'))
            ->assertRedirect(route('login'));

        $this->put(route('admin.products.reorder'), [
            'product_ids' => [],
        ])->assertRedirect(route('login'));
    }

    // ---------------------------------------------------------
    // PRODUCTCATEGORIEËN
    // ---------------------------------------------------------

    public function test_admin_can_create_product_category(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.product-categories.store'), [
                'name' => 'Aardappelen',
                'description' => 'Verse aardappelen',
                'sort_order' => 1,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.product-categories.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_categories', [
            'name' => 'Aardappelen',
            'slug' => 'aardappelen',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_product_category(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->put(
                route('admin.product-categories.update', $category),
                [
                    'name' => 'Verse aardappelen',
                    'description' => 'Ons assortiment aardappelen',
                    'sort_order' => 2,
                    'is_active' => true,
                ]
            )
            ->assertRedirect(route('admin.product-categories.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_categories', [
            'id' => $category->id,
            'name' => 'Verse aardappelen',
            'slug' => 'verse-aardappelen',
            'sort_order' => 2,
        ]);
    }

    public function test_categories_receive_unique_slugs(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin);

        foreach ([1, 2] as $number) {
            $this->post(route('admin.product-categories.store'), [
                'name' => 'Aardappelen',
                'sort_order' => $number,
                'is_active' => true,
            ])->assertSessionHasNoErrors();
        }

        $this->assertDatabaseHas('product_categories', [
            'slug' => 'aardappelen',
        ]);

        $this->assertDatabaseHas('product_categories', [
            'slug' => 'aardappelen-2',
        ]);
    }

    public function test_required_category_fields_are_validated(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.product-categories.store'), [])
            ->assertSessionHasErrors([
                'name',
                'sort_order',
                'is_active',
            ]);

        $this->assertSame(0, ProductCategory::count());
    }

    public function test_admin_can_deactivate_category(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->put(
                route('admin.product-categories.update', $category),
                [
                    'name' => $category->name,
                    'description' => $category->description,
                    'sort_order' => $category->sort_order,
                    'is_active' => false,
                ]
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_categories', [
            'id' => $category->id,
            'is_active' => false,
        ]);
    }

    // ---------------------------------------------------------
    // PRODUCTEN AANMAKEN
    // ---------------------------------------------------------

    public function test_admin_can_create_product(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->post(
                route('admin.products.store'),
                $this->validProductData($category)
            )
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'product_category_id' => $category->id,
            'name' => 'Charlotte 5 kg',
            'slug' => 'charlotte-5-kg',
            'sku' => 'AARD-CHAR-5.0',
            'unit' => 'kg',
            'price' => 6.50,
            'is_active' => true,
        ]);
    }

    public function test_system_admin_can_create_product(): void
    {
        $systemAdmin = $this->createUserWithRole('system_admin');
        $category = $this->createCategory();

        $this->actingAs($systemAdmin)
            ->post(
                route('admin.products.store'),
                $this->validProductData($category)
            )
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame(1, Product::count());
    }

    public function test_products_receive_unique_slugs(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin);

        $this->post(
            route('admin.products.store'),
            $this->validProductData($category, [
                'name' => 'Bintje 10 kg',
                'sku' => 'BIN-001',
            ])
        )->assertSessionHasNoErrors();

        $this->post(
            route('admin.products.store'),
            $this->validProductData($category, [
                'name' => 'Bintje 10 kg',
                'sku' => 'BIN-002',
            ])
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'slug' => 'bintje-10-kg',
        ]);

        $this->assertDatabaseHas('products', [
            'slug' => 'bintje-10-kg-2',
        ]);
    }

    public function test_duplicate_sku_is_rejected(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->createProduct($category);

        $this->actingAs($admin)
            ->post(
                route('admin.products.store'),
                $this->validProductData($category, [
                    'sku' => 'AARD-BIN-10',
                ])
            )
            ->assertSessionHasErrors('sku');

        $this->assertSame(1, Product::count());
    }

    public function test_product_sku_is_generated_when_not_supplied(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->post(
                route('admin.products.store'),
                $this->validProductData($category, [
                    'sku' => null,
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'name' => 'Charlotte 5 kg',
            'sku' => 'AARD-CHAR-5.0',
        ]);
    }

    public function test_sku_preview_returns_generated_code(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->getJson(route('admin.products.sku-preview', [
                'product_category_id' => $category->id,
                'name' => 'Kriel 5kg',
                'unit_quantity' => 5,
                'stock_unit' => 'package',
            ]))
            ->assertOk()
            ->assertJson([
                'sku' => 'AARD-KRIE-5.0',
                'exists' => false,
                'suggested_sku' => 'AARD-KRIE-5.0',
            ]);
    }

    public function test_sku_preview_detects_existing_code_and_suggests_next_suffix(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $this->createProduct($category, ['sku' => 'AARD-KRIE-2.5']);
        $this->createProduct($category, [
            'name' => 'Kriel 2.5kg tweede',
            'slug' => 'kriel-2-5kg-tweede',
            'sku' => 'AARD-KRIE-2.5-2',
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.products.sku-preview', [
                'product_category_id' => $category->id,
                'name' => 'Kriel 2.5kg',
                'unit_quantity' => 2.5,
                'stock_unit' => 'package',
            ]))
            ->assertOk()
            ->assertJson([
                'sku' => 'AARD-KRIE-2.5',
                'exists' => true,
                'suggested_sku' => 'AARD-KRIE-2.5-3',
            ]);
    }

    public function test_bulk_product_receives_bulk_sku(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), $this->validProductData($category, [
                'name' => 'Kriel Bulk',
                'sku' => null,
                'stock_unit' => 'kg',
                'packages_per_crate' => null,
                'kg_per_crate' => 100,
            ]))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'name' => 'Kriel Bulk',
            'sku' => 'AARD-KRIE-BU',
        ]);
    }

    public function test_duplicate_generated_sku_receives_numeric_suffix(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $this->createProduct($category, ['sku' => 'AARD-CHAR-5.0']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), $this->validProductData($category, [
                'sku' => null,
            ]))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'name' => 'Charlotte 5 kg',
            'sku' => 'AARD-CHAR-5.0-2',
        ]);
    }

    // ---------------------------------------------------------
    // PRODUCTEN BEWERKEN
    // ---------------------------------------------------------

    public function test_admin_can_update_product(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        $this->actingAs($admin)
            ->put(
                route('admin.products.update', $product),
                $this->validProductData($category, [
                    'name' => 'Bintje 5 kg',
                    'sku' => 'AARD-BIN-05',
                    'price' => 5.25,
                ])
            )
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Bintje 5 kg',
            'slug' => 'bintje-5-kg',
            'sku' => 'AARD-BIN-10',
            'price' => 5.25,
        ]);

        $this->assertSame(1, Product::count());
    }

    public function test_updating_product_without_renaming_preserves_slug(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        $this->actingAs($admin)
            ->put(
                route('admin.products.update', $product),
                $this->validProductData($category, [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'price' => 9.95,
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'bintje-10-kg',
            $product->fresh()->slug
        );

        $this->assertSame(
            '9.95',
            $product->fresh()->price
        );
    }

    public function test_admin_can_deactivate_product(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        $this->actingAs($admin)
            ->put(
                route('admin.products.update', $product),
                $this->validProductData($category, [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'is_active' => false,
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_active' => false,
        ]);
    }

    // ---------------------------------------------------------
    // VALIDATIE
    // ---------------------------------------------------------

    public function test_required_product_fields_are_validated(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [])
            ->assertSessionHasErrors([
                'product_category_id',
                'name',
                'unit',
                'unit_quantity',
                'price',
                'is_active',
            ]);

        $this->assertSame(0, Product::count());
    }

    public function test_negative_price_is_rejected(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->post(
                route('admin.products.store'),
                $this->validProductData($category, [
                    'price' => -5,
                ])
            )
            ->assertSessionHasErrors('price');

        $this->assertSame(0, Product::count());
    }

    public function test_zero_quantity_is_rejected(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->post(
                route('admin.products.store'),
                $this->validProductData($category, [
                    'unit_quantity' => 0,
                ])
            )
            ->assertSessionHasErrors('unit_quantity');

        $this->assertSame(0, Product::count());
    }

    public function test_inactive_category_cannot_be_used_for_new_product(): void
    {
        $admin = $this->createUserWithRole('admin');

        $category = $this->createCategory([
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->post(
                route('admin.products.store'),
                $this->validProductData($category)
            )
            ->assertSessionHasErrors('product_category_id');

        $this->assertSame(0, Product::count());
    }

    public function test_existing_product_can_keep_inactive_category(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        $category->update([
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->put(
                route('admin.products.update', $product),
                $this->validProductData($category, [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'price' => 9.50,
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertSame(
            '9.50',
            $product->fresh()->price
        );
    }

    // ---------------------------------------------------------
    // ZOEKEN EN FILTEREN
    // ---------------------------------------------------------

    public function test_admin_can_search_products_by_name(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->createProduct($category);

        $this->createProduct($category, [
            'name' => 'Charlotte 5 kg',
            'slug' => 'charlotte-5-kg',
            'sku' => 'AARD-CHA-05',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.index', [
                'search' => 'Charlotte',
            ]))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/products/index')
                    ->has('products.data', 1)
                    ->where(
                        'products.data.0.name',
                        'Charlotte 5 kg'
                    )
            );
    }

    public function test_admin_can_filter_products_by_category(): void
    {
        $admin = $this->createUserWithRole('admin');

        $potatoes = $this->createCategory();

        $prepared = $this->createCategory([
            'name' => 'Bereide producten',
            'slug' => 'bereide-producten',
        ]);

        $this->createProduct($potatoes);

        $this->createProduct($prepared, [
            'name' => 'Verse puree',
            'slug' => 'verse-puree',
            'sku' => 'PUREE-001',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.index', [
                'category' => $prepared->id,
            ]))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/products/index')
                    ->has('products.data', 1)
                    ->where(
                        'products.data.0.name',
                        'Verse puree'
                    )
            );
    }

    public function test_product_list_is_paginated(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        for ($i = 1; $i <= 20; $i++) {
            $this->createProduct($category, [
                'name' => sprintf('Product %02d', $i),
                'slug' => sprintf('product-%02d', $i),
                'sku' => sprintf('PROD-%02d', $i),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertInertia(
                fn($page) => $page
                    ->component('admin/products/index')
                    ->has('products.data', 15)
                    ->where('products.total', 20)
                    ->where('products.last_page', 2)
            );
    }


    // ---------------------------------------------------------
    // PRODUCTVOLGORDE
    // ---------------------------------------------------------

    public function test_new_product_is_automatically_added_at_the_end(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $this->createProduct($category, ['sort_order' => 3]);
        $this->createProduct($category, [
            'name' => 'Nicola 5 kg',
            'slug' => 'nicola-5-kg',
            'sku' => 'NIC-005',
            'sort_order' => 7,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), $this->validProductData($category))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'name' => 'Charlotte 5 kg',
            'sort_order' => 8,
        ]);
    }

    public function test_admin_can_reorder_all_products(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $first = $this->createProduct($category, ['sort_order' => 0]);
        $second = $this->createProduct($category, [
            'name' => 'Nicola 5 kg',
            'slug' => 'nicola-5-kg',
            'sku' => 'NIC-005',
            'sort_order' => 1,
        ]);
        $third = $this->createProduct($category, [
            'name' => 'Charlotte 5 kg',
            'slug' => 'charlotte-5-kg',
            'sku' => 'CHA-005',
            'sort_order' => 2,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.reorder'), [
                'product_ids' => [$third->id, $first->id, $second->id],
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $third->fresh()->sort_order);
        $this->assertSame(1, $first->fresh()->sort_order);
        $this->assertSame(2, $second->fresh()->sort_order);
    }

    public function test_system_admin_can_reorder_products(): void
    {
        $systemAdmin = $this->createUserWithRole('system_admin');
        $category = $this->createCategory();
        $product = $this->createProduct($category, ['sort_order' => 5]);

        $this->actingAs($systemAdmin)
            ->put(route('admin.products.reorder'), [
                'product_ids' => [$product->id],
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $product->fresh()->sort_order);
    }

    public function test_reorder_rejects_duplicate_product_ids(): void
    {
        $admin = $this->createUserWithRole('admin');
        $product = $this->createProduct($this->createCategory(), [
            'sort_order' => 4,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.reorder'), [
                'product_ids' => [$product->id, $product->id],
            ])
            ->assertSessionHasErrors('product_ids.1');

        $this->assertSame(4, $product->fresh()->sort_order);
    }

    public function test_reorder_rejects_unknown_product_ids(): void
    {
        $admin = $this->createUserWithRole('admin');
        $product = $this->createProduct($this->createCategory(), [
            'sort_order' => 4,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.reorder'), [
                'product_ids' => [$product->id, 999999],
            ])
            ->assertSessionHasErrors('product_ids.1');

        $this->assertSame(4, $product->fresh()->sort_order);
    }

    public function test_reorder_rejects_incomplete_product_list(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $first = $this->createProduct($category, ['sort_order' => 3]);
        $second = $this->createProduct($category, [
            'name' => 'Nicola 5 kg',
            'slug' => 'nicola-5-kg',
            'sku' => 'NIC-005',
            'sort_order' => 4,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.reorder'), [
                'product_ids' => [$first->id],
            ])
            ->assertSessionHasErrors('product_ids');

        $this->assertSame(3, $first->fresh()->sort_order);
        $this->assertSame(4, $second->fresh()->sort_order);
    }

    public function test_updating_product_does_not_change_its_order(): void
    {
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $product = $this->createProduct($category, ['sort_order' => 9]);

        $this->actingAs($admin)
            ->put(
                route('admin.products.update', $product),
                $this->validProductData($category, [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'sort_order' => 0,
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertSame(9, $product->fresh()->sort_order);
    }

    // ---------------------------------------------------------
    // PRODUCTAFBEELDINGEN
    // ---------------------------------------------------------

    public function test_admin_can_create_product_with_image(): void
    {
        Storage::fake('public');
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), $this->validProductData($category, [
                'image' => UploadedFile::fake()->image('aardappelen.jpg'),
            ]))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $product = Product::firstOrFail();
        $this->assertNotNull($product->image_path);
        $this->assertStringStartsWith('products/', $product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
        $this->assertSame(
            Storage::disk('public')->url($product->image_path),
            $product->image_url
        );
    }

    public function test_product_without_image_has_no_image_url(): void
    {
        $product = $this->createProduct($this->createCategory());

        $this->assertNull($product->image_path);
        $this->assertNull($product->image_url);
        $this->assertArrayHasKey('image_url', $product->toArray());
    }

    public function test_admin_can_replace_existing_product_image(): void
    {
        Storage::fake('public');
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $oldPath = UploadedFile::fake()->image('oud.jpg')->store('products', 'public');
        $product = $this->createProduct($category, ['image_path' => $oldPath]);

        $this->actingAs($admin)
            ->post(route('admin.products.update', $product), array_merge(
                $this->validProductData($category, [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'image' => UploadedFile::fake()->image('nieuw.png'),
                ]),
                ['_method' => 'PUT']
            ))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $newPath = $product->fresh()->image_path;
        $this->assertNotNull($newPath);
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertExists($newPath);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_admin_can_remove_existing_product_image(): void
    {
        Storage::fake('public');
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $path = UploadedFile::fake()->image('oud.jpg')->store('products', 'public');
        $product = $this->createProduct($category, ['image_path' => $path]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $this->validProductData($category, [
                'name' => $product->name,
                'sku' => $product->sku,
                'remove_image' => true,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertNull($product->fresh()->image_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_updating_product_without_image_changes_keeps_existing_image(): void
    {
        Storage::fake('public');
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();
        $path = UploadedFile::fake()->image('bestaand.jpg')->store('products', 'public');
        $product = $this->createProduct($category, ['image_path' => $path]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $this->validProductData($category, [
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => 9.95,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame($path, $product->fresh()->image_path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_non_image_file_is_rejected(): void
    {
        Storage::fake('public');
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), $this->validProductData($category, [
                'image' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Product::count());
        $this->assertSame([], Storage::disk('public')->allFiles('products'));
    }

    public function test_image_larger_than_five_megabytes_is_rejected(): void
    {
        Storage::fake('public');
        $admin = $this->createUserWithRole('admin');
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), $this->validProductData($category, [
                'image' => UploadedFile::fake()->image('groot.jpg')->size(5121),
            ]))
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Product::count());
    }

    public function test_customer_cannot_upload_product_image(): void
    {
        Storage::fake('public');
        $customer = $this->createUserWithRole('customer');
        $category = $this->createCategory();

        $this->actingAs($customer)
            ->post(route('admin.products.store'), $this->validProductData($category, [
                'image' => UploadedFile::fake()->image('verboden.jpg'),
            ]))
            ->assertForbidden();

        $this->assertSame(0, Product::count());
        $this->assertSame([], Storage::disk('public')->allFiles('products'));
    }
}
