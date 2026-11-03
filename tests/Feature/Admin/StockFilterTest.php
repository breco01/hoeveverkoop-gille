<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductStock;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StockFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ProductCategory $category;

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

        $this->category = ProductCategory::query()->create([
            'name' => 'Aardappelen',
            'slug' => 'aardappelen',
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    private function createProduct(
        string $name,
        int $sortOrder,
        bool $isActive = true,
        ?float $quantity = null,
        float $reserved = 0,
        float $minimum = 0
    ): Product {
        $product = Product::query()->create([
            'product_category_id' => $this->category->id,
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'sku' => 'TEST-' . $sortOrder,
            'unit' => 'kg',
            'unit_quantity' => '1.000',
            'stock_unit' => 'package',
            'price' => '2.50',
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
        ]);

        if ($quantity !== null) {
            ProductStock::query()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'reserved_quantity' => $reserved,
                'minimum_quantity' => $minimum,
            ]);
        }

        return $product;
    }

    public function test_all_products_are_displayed_in_product_management_order(): void
    {
        $this->createProduct('Product C', 3);
        $this->createProduct('Product A', 1);
        $this->createProduct('Product B', 2);

        $this->actingAs($this->admin)
            ->get('/admin/stock')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('admin/stock/index')
                    ->where('products.data.0.name', 'Product A')
                    ->where('products.data.1.name', 'Product B')
                    ->where('products.data.2.name', 'Product C')
            );
    }

    public function test_active_filter_excludes_inactive_products(): void
    {
        $this->createProduct('Actief product', 1);
        $this->createProduct('Inactief product', 2, false);

        $this->actingAs($this->admin)
            ->get('/admin/stock?status=active')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->where('products.total', 1)
                    ->where('products.data.0.name', 'Actief product')
                    ->where('filters.status', 'active')
            );
    }

    public function test_inactive_filter_excludes_active_products(): void
    {
        $this->createProduct('Actief product', 1);
        $this->createProduct('Inactief product', 2, false);

        $this->actingAs($this->admin)
            ->get('/admin/stock?status=inactive')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->where('products.total', 1)
                    ->where('products.data.0.name', 'Inactief product')
            );
    }

    public function test_low_stock_filter_uses_available_stock(): void
    {
        $this->createProduct('Lage voorraad', 1, true, 20, 15, 10);
        $this->createProduct('Voldoende voorraad', 2, true, 20, 0, 10);
        $this->createProduct('Uitgeput product', 3, true, 0, 0, 10);
        $this->createProduct('Inactief product', 4, false, 5, 0, 10);

        $this->actingAs($this->admin)
            ->get('/admin/stock?status=low_stock')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->where('products.total', 1)
                    ->where('products.data.0.name', 'Lage voorraad')
                    ->where('statistics.low_stock', 1)
            );
    }

    public function test_out_of_stock_filter_excludes_inactive_products(): void
    {
        $this->createProduct('Uitgeput product', 1, true, 0);
        $this->createProduct('Geen voorraadrecord', 2);
        $this->createProduct('Voldoende voorraad', 3, true, 20);
        $this->createProduct('Inactief uitgeput', 4, false, 0);

        $this->actingAs($this->admin)
            ->get('/admin/stock?status=out_of_stock')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->where('products.total', 2)
                    ->where('products.data.0.name', 'Uitgeput product')
                    ->where('products.data.1.name', 'Geen voorraadrecord')
                    ->where('statistics.out_of_stock', 2)
            );
    }

    public function test_search_and_status_filter_work_together(): void
    {
        $this->createProduct('Bloemig actief', 1);
        $this->createProduct('Bloemig inactief', 2, false);
        $this->createProduct('Friet actief', 3);

        $this->actingAs($this->admin)
            ->get('/admin/stock?search=Bloemig&status=active')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->where('products.total', 1)
                    ->where('products.data.0.name', 'Bloemig actief')
                    ->where('filters.search', 'Bloemig')
                    ->where('filters.status', 'active')
            );
    }

    public function test_statistics_do_not_change_when_filtering(): void
    {
        $this->createProduct('Uitgeput actief', 1, true, 0);
        $this->createProduct('Lage voorraad actief', 2, true, 5, 0, 10);
        $this->createProduct('Voldoende voorraad', 3, true, 20, 0, 10);
        $this->createProduct('Uitgeput inactief', 4, false, 0);

        $this->actingAs($this->admin)
            ->get('/admin/stock?status=active&search=Voldoende')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->where('products.total', 1)
                    ->where('statistics.total_products', 4)
                    ->where('statistics.low_stock', 1)
                    ->where('statistics.out_of_stock', 1)
            );
    }

    public function test_invalid_status_falls_back_to_all_products(): void
    {
        $this->createProduct('Product A', 1);
        $this->createProduct('Product B', 2, false);

        $this->actingAs($this->admin)
            ->get('/admin/stock?status=unknown')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->where('products.total', 2)
                    ->where('filters.status', 'all')
            );
    }
}
