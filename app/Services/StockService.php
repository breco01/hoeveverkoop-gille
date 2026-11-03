<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class StockService
{
    private const SCALE = 1000;

    /**
     * Add physical stock.
     */
    /**
     * Add physical stock.
     *
     * Only strictly positive quantities are allowed.
     */
    public function addStock(
        Product $product,
        string $quantity,
        ?User $user = null,
        ?string $reason = null
    ): StockMovement {
        if ($this->toUnits($quantity) <= 0) {
            throw new InvalidArgumentException(
                'De toe te voegen hoeveelheid moet groter zijn dan nul.'
            );
        }

        return $this->changeStock(
            $product,
            StockMovement::TYPE_ADDITION,
            $quantity,
            '0',
            $user,
            $reason
        );
    }

    /**
     * Remove unreserved physical stock.
     */
    public function removeStock(
        Product $product,
        string $quantity,
        ?User $user = null,
        ?string $reason = null
    ): StockMovement {
        return $this->changeStock(
            $product,
            StockMovement::TYPE_REMOVAL,
            $this->negate($quantity),
            '0',
            $user,
            $reason
        );
    }

    /**
     * Correct physical stock to an absolute quantity.
     */
    public function correctStock(
        Product $product,
        string $newQuantity,
        ?User $user = null,
        ?string $reason = null
    ): StockMovement {
        $this->validateStockQuantity($product, $newQuantity);

        $target = $this->toUnits($newQuantity);

        return $this->execute(
            $product,
            StockMovement::TYPE_CORRECTION,
            function (int $current, int $reserved) use ($target): array {
                return [$target - $current, 0];
            },
            $user,
            $reason
        );
    }

    /**
     * Reserve stock without changing physical quantity.
     */
    public function reserveStock(
        Product $product,
        string $quantity,
        ?User $user = null,
        ?string $reason = null,
        ?Model $reference = null
    ): StockMovement {
        return $this->changeStock(
            $product,
            StockMovement::TYPE_RESERVATION,
            '0',
            $quantity,
            $user,
            $reason,
            $reference
        );
    }

    /**
     * Release previously reserved stock.
     */
    public function releaseStock(
        Product $product,
        string $quantity,
        ?User $user = null,
        ?string $reason = null,
        ?Model $reference = null
    ): StockMovement {
        return $this->changeStock(
            $product,
            StockMovement::TYPE_RELEASE,
            '0',
            $this->negate($quantity),
            $user,
            $reason,
            $reference
        );
    }

    /**
     * Fulfill reserved stock.
     *
     * Both physical and reserved quantities decrease.
     */
    public function fulfillStock(
        Product $product,
        string $quantity,
        ?User $user = null,
        ?string $reason = null,
        ?Model $reference = null
    ): StockMovement {
        $negativeQuantity = $this->negate($quantity);

        return $this->changeStock(
            $product,
            StockMovement::TYPE_FULFILLMENT,
            $negativeQuantity,
            $negativeQuantity,
            $user,
            $reason,
            $reference
        );
    }

    /**
     * Apply a stock change.
     */
    private function changeStock(
        Product $product,
        string $type,
        string $quantityChange,
        string $reservedChange,
        ?User $user,
        ?string $reason,
        ?Model $reference = null
    ): StockMovement {
        $this->validateStockQuantity($product, $quantityChange);
        $this->validateStockQuantity($product, $reservedChange);

        $physicalDelta = $this->toUnits($quantityChange);
        $reservedDelta = $this->toUnits($reservedChange);

        if ($physicalDelta === 0 && $reservedDelta === 0) {
            throw new InvalidArgumentException(
                'De voorraadwijziging moet groter zijn dan nul.'
            );
        }

        return $this->execute(
            $product,
            $type,
            fn(int $current, int $reserved): array => [
                $physicalDelta,
                $reservedDelta,
            ],
            $user,
            $reason,
            $reference
        );
    }

    /**
     * Execute a stock mutation and register its history atomically.
     */
    private function execute(
        Product $product,
        string $type,
        callable $calculateChanges,
        ?User $user,
        ?string $reason,
        ?Model $reference = null
    ): StockMovement {
        return DB::transaction(function () use (
            $product,
            $type,
            $calculateChanges,
            $user,
            $reason,
            $reference
        ): StockMovement {
            ProductStock::query()->insertOrIgnore([
                'product_id' => $product->getKey(),
                'quantity' => 0,
                'reserved_quantity' => 0,
                'minimum_quantity' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $stock = ProductStock::query()
                ->where('product_id', $product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $before = $this->toUnits($stock->quantity);
            $reservedBefore = $this->toUnits(
                $stock->reserved_quantity
            );

            [$physicalDelta, $reservedDelta] = $calculateChanges(
                $before,
                $reservedBefore
            );

            $after = $before + $physicalDelta;
            $reservedAfter = $reservedBefore + $reservedDelta;

            if ($after < 0) {
                throw new RuntimeException(
                    'De fysieke voorraad mag niet negatief worden.'
                );
            }

            if ($reservedAfter < 0) {
                throw new RuntimeException(
                    'De gereserveerde voorraad mag niet negatief worden.'
                );
            }

            if ($reservedAfter > $after) {
                throw new RuntimeException(
                    'Er is onvoldoende beschikbare voorraad.'
                );
            }

            if ($physicalDelta === 0 && $reservedDelta === 0) {
                throw new InvalidArgumentException(
                    'De voorraad blijft ongewijzigd.'
                );
            }

            $stock->update([
                'quantity' => $this->fromUnits($after),
                'reserved_quantity' => $this->fromUnits($reservedAfter),
            ]);

            $movement = new StockMovement([
                'product_id' => $product->getKey(),
                'user_id' => $user?->getKey(),
                'type' => $type,
                'quantity_change' => $this->fromUnits($physicalDelta),
                'reserved_quantity_change' => $this->fromUnits(
                    $reservedDelta
                ),
                'quantity_before' => $this->fromUnits($before),
                'quantity_after' => $this->fromUnits($after),
                'reserved_quantity_before' => $this->fromUnits(
                    $reservedBefore
                ),
                'reserved_quantity_after' => $this->fromUnits(
                    $reservedAfter
                ),
                'reason' => $reason,
            ]);

            if ($reference !== null) {
                if (!$reference->exists) {
                    throw new InvalidArgumentException(
                        'De referentie moet eerst opgeslagen zijn.'
                    );
                }

                $movement->reference()->associate($reference);
            }

            $movement->save();

            return $movement;
        }, 5);
    }

    /**
     * Validate the quantity precision for the product's stock unit.
     */
    private function validateStockQuantity(
        Product $product,
        string $quantity
    ): void {
        $units = $this->toUnits($quantity);

        if (
            $product->stock_unit === 'package'
            && $units % self::SCALE !== 0
        ) {
            throw new InvalidArgumentException(
                'Voor verpakte producten moet de hoeveelheid een volledig aantal zakken zijn.'
            );
        }
    }

    /**
     * Convert a decimal quantity to integer thousandths.
     */
    private function toUnits(string $quantity): int
    {
        if (!preg_match('/^-?\d+(?:\.\d{1,3})?$/', $quantity)) {
            throw new InvalidArgumentException(
                'Gebruik een geldige hoeveelheid met maximaal drie decimalen.'
            );
        }

        $negative = str_starts_with($quantity, '-');
        $absolute = ltrim($quantity, '-');

        [$whole, $fraction] = array_pad(
            explode('.', $absolute, 2),
            2,
            '0'
        );

        $fraction = str_pad($fraction, 3, '0');

        $units = ((int) $whole * self::SCALE) + (int) $fraction;

        return $negative ? -$units : $units;
    }

    /**
     * Convert integer thousandths to a decimal string.
     */
    private function fromUnits(int $units): string
    {
        $negative = $units < 0 ? '-' : '';
        $absolute = abs($units);

        return sprintf(
            '%s%d.%03d',
            $negative,
            intdiv($absolute, self::SCALE),
            $absolute % self::SCALE
        );
    }

    /**
     * Negate a positive quantity.
     */
    private function negate(string $quantity): string
    {
        if ($this->toUnits($quantity) <= 0) {
            throw new InvalidArgumentException(
                'De hoeveelheid moet groter zijn dan nul.'
            );
        }

        return '-' . $quantity;
    }
}
