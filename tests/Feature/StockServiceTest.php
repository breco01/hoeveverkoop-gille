<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockService $stockService;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stockService = app(StockService::class);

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
            'price' => '2.50',
            'sort_order' => 0,
            'is_active' => true,
        ]);
    }

    public function test_stock_can_be_added(): void
    {
        $movement = $this->stockService->addStock(
            $this->product,
            '500.000',
            null,
            'Nieuwe levering'
        );

        $this->assertSame(
            StockMovement::TYPE_ADDITION,
            $movement->type
        );

        $this->assertSame('500.000', $movement->quantity_change);
        $this->assertSame('0.000', $movement->quantity_before);
        $this->assertSame('500.000', $movement->quantity_after);

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
            'quantity' => 500,
            'reserved_quantity' => 0,
        ]);

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_stock_can_be_removed(): void
    {
        $this->stockService->addStock($this->product, '500.000');

        $movement = $this->stockService->removeStock(
            $this->product,
            '125.500',
            null,
            'Beschadigde aardappelen'
        );

        $this->assertSame('-125.500', $movement->quantity_change);
        $this->assertSame('374.500', $movement->quantity_after);

        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_stock_cannot_become_negative(): void
    {
        $this->stockService->addStock($this->product, '100.000');

        try {
            $this->stockService->removeStock(
                $this->product,
                '150.000'
            );

            $this->fail('Een negatieve voorraad werd toegestaan.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'De fysieke voorraad mag niet negatief worden.',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            '100.000',
            $this->product->fresh()->stock->quantity
        );

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_stock_can_be_corrected(): void
    {
        $this->stockService->addStock($this->product, '500.000');

        $movement = $this->stockService->correctStock(
            $this->product,
            '475.250',
            null,
            'Resultaat inventaris'
        );

        $this->assertSame(
            StockMovement::TYPE_CORRECTION,
            $movement->type
        );

        $this->assertSame('-24.750', $movement->quantity_change);
        $this->assertSame('475.250', $movement->quantity_after);
    }

    public function test_stock_can_be_reserved(): void
    {
        $this->stockService->addStock($this->product, '500.000');

        $movement = $this->stockService->reserveStock(
            $this->product,
            '125.000'
        );

        $stock = $this->product->fresh()->stock;

        $this->assertSame(
            StockMovement::TYPE_RESERVATION,
            $movement->type
        );

        $this->assertSame('500.000', $stock->quantity);
        $this->assertSame('125.000', $stock->reserved_quantity);
        $this->assertEquals(375, $stock->available_quantity);
    }

    public function test_stock_cannot_be_over_reserved(): void
    {
        $this->stockService->addStock($this->product, '100.000');

        try {
            $this->stockService->reserveStock(
                $this->product,
                '150.000'
            );

            $this->fail('Een te grote reservering werd toegestaan.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Er is onvoldoende beschikbare voorraad.',
                $exception->getMessage()
            );
        }

        $stock = $this->product->fresh()->stock;

        $this->assertSame('0.000', $stock->reserved_quantity);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_reserved_stock_can_be_released(): void
    {
        $this->stockService->addStock($this->product, '500.000');

        $this->stockService->reserveStock(
            $this->product,
            '100.000'
        );

        $movement = $this->stockService->releaseStock(
            $this->product,
            '40.000'
        );

        $stock = $this->product->fresh()->stock;

        $this->assertSame(
            StockMovement::TYPE_RELEASE,
            $movement->type
        );

        $this->assertSame('60.000', $stock->reserved_quantity);
        $this->assertEquals(440, $stock->available_quantity);
    }

    public function test_cannot_release_more_than_reserved(): void
    {
        $this->stockService->addStock($this->product, '500.000');

        $this->stockService->reserveStock(
            $this->product,
            '100.000'
        );

        $this->expectException(RuntimeException::class);

        $this->stockService->releaseStock(
            $this->product,
            '150.000'
        );
    }

    public function test_reserved_stock_can_be_fulfilled(): void
    {
        $this->stockService->addStock($this->product, '500.000');

        $this->stockService->reserveStock(
            $this->product,
            '125.000'
        );

        $movement = $this->stockService->fulfillStock(
            $this->product,
            '125.000'
        );

        $stock = $this->product->fresh()->stock;

        $this->assertSame(
            StockMovement::TYPE_FULFILLMENT,
            $movement->type
        );

        $this->assertSame('375.000', $stock->quantity);
        $this->assertSame('0.000', $stock->reserved_quantity);
        $this->assertEquals(375, $stock->available_quantity);
    }

    public function test_cannot_fulfill_more_than_reserved(): void
    {
        $this->stockService->addStock($this->product, '500.000');

        $this->stockService->reserveStock(
            $this->product,
            '100.000'
        );

        try {
            $this->stockService->fulfillStock(
                $this->product,
                '150.000'
            );

            $this->fail('Een te grote afboeking werd toegestaan.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'De gereserveerde voorraad mag niet negatief worden.',
                $exception->getMessage()
            );
        }

        $stock = $this->product->fresh()->stock;

        $this->assertSame('500.000', $stock->quantity);
        $this->assertSame('100.000', $stock->reserved_quantity);

        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_reserved_stock_cannot_be_removed(): void
    {
        $this->stockService->addStock($this->product, '500.000');

        $this->stockService->reserveStock(
            $this->product,
            '400.000'
        );

        $this->expectException(RuntimeException::class);

        $this->stockService->removeStock(
            $this->product,
            '200.000'
        );
    }

    public function test_invalid_decimal_precision_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->stockService->addStock(
            $this->product,
            '10.1234'
        );
    }

    public function test_negative_addition_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->stockService->addStock(
            $this->product,
            '-10.000'
        );
    }

    public function test_zero_quantity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->stockService->reserveStock(
            $this->product,
            '0.000'
        );
    }

    public function test_stock_history_contains_correct_values(): void
    {
        $this->stockService->addStock(
            $this->product,
            '500.000',
            null,
            'Nieuwe levering'
        );

        $movement = $this->stockService->reserveStock(
            $this->product,
            '125.000',
            null,
            'Nieuwe bestelling'
        );

        $this->assertSame('500.000', $movement->quantity_before);
        $this->assertSame('500.000', $movement->quantity_after);

        $this->assertSame(
            '0.000',
            $movement->reserved_quantity_before
        );

        $this->assertSame(
            '125.000',
            $movement->reserved_quantity_after
        );

        $this->assertSame(
            'Nieuwe bestelling',
            $movement->reason
        );

        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_failed_stock_change_does_not_create_history(): void
    {
        $this->stockService->addStock($this->product, '100.000');

        try {
            $this->stockService->removeStock(
                $this->product,
                '200.000'
            );
        } catch (RuntimeException) {
            // Expected: the transaction is rolled back.
        }

        $this->assertSame(
            '100.000',
            $this->product->fresh()->stock->quantity
        );

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_stock_record_is_created_automatically(): void
    {
        $this->assertDatabaseCount('product_stocks', 0);

        $this->stockService->addStock(
            $this->product,
            '100.000'
        );

        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $this->product->id,
        ]);

        $this->assertDatabaseCount('product_stocks', 1);
    }

    public function test_stock_record_is_not_duplicated(): void
    {
        $this->stockService->addStock($this->product, '100.000');

        $this->stockService->addStock($this->product, '50.000');

        $this->assertDatabaseCount('product_stocks', 1);

        $this->assertSame(
            '150.000',
            $this->product->fresh()->stock->quantity
        );
    }
}
