<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const STOCK_COLUMNS = [
        'quantity',
        'reserved_quantity',
        'minimum_quantity',
    ];

    private const MOVEMENT_COLUMNS = [
        'quantity_change',
        'reserved_quantity_change',
        'quantity_before',
        'quantity_after',
        'reserved_quantity_before',
        'reserved_quantity_after',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $products = DB::table('products')
                ->where('stock_unit', 'kg')
                ->get();

            foreach ($products as $product) {
                if ($this->isBulk($product->name)) {
                    continue;
                }

                if ($product->unit !== 'kg') {
                    throw new RuntimeException(
                        "Product {$product->id}: onverwachte gewichtseenheid."
                    );
                }

                $weight = $this->toThousandths(
                    (string) $product->unit_quantity
                );

                if ($weight <= 0) {
                    throw new RuntimeException(
                        "Product {$product->id}: ongeldig verpakkingsgewicht."
                    );
                }

                $this->convertStock($product->id, $weight, true);
                $this->convertMovements($product->id, $weight, true);

                DB::table('products')
                    ->where('id', $product->id)
                    ->update(['stock_unit' => 'package']);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $products = DB::table('products')
                ->where('stock_unit', 'package')
                ->get();

            foreach ($products as $product) {
                $weight = $this->toThousandths(
                    (string) $product->unit_quantity
                );

                if ($weight <= 0) {
                    throw new RuntimeException(
                        "Product {$product->id}: ongeldig verpakkingsgewicht."
                    );
                }

                $this->convertStock($product->id, $weight, false);
                $this->convertMovements($product->id, $weight, false);

                DB::table('products')
                    ->where('id', $product->id)
                    ->update(['stock_unit' => 'kg']);
            }
        });
    }

    private function convertStock(
        int $productId,
        int $weight,
        bool $toPackages
    ): void {
        $stock = DB::table('product_stocks')
            ->where('product_id', $productId)
            ->first();

        if ($stock === null) {
            return;
        }

        $values = [];

        foreach (self::STOCK_COLUMNS as $column) {
            $values[$column] = $this->convert(
                (string) $stock->{$column},
                $weight,
                $toPackages,
                $productId,
                $column
            );
        }

        DB::table('product_stocks')
            ->where('id', $stock->id)
            ->update($values);
    }

    private function convertMovements(
        int $productId,
        int $weight,
        bool $toPackages
    ): void {
        $movements = DB::table('stock_movements')
            ->where('product_id', $productId)
            ->get();

        foreach ($movements as $movement) {
            $values = [];

            foreach (self::MOVEMENT_COLUMNS as $column) {
                $values[$column] = $this->convert(
                    (string) $movement->{$column},
                    $weight,
                    $toPackages,
                    $productId,
                    $column
                );
            }

            DB::table('stock_movements')
                ->where('id', $movement->id)
                ->update($values);
        }
    }

    private function convert(
        string $quantity,
        int $weight,
        bool $toPackages,
        int $productId,
        string $column
    ): string {
        $value = $this->toThousandths($quantity);

        if ($toPackages) {
            $numerator = $value * 1000;

            if ($numerator % $weight !== 0) {
                throw new RuntimeException(
                    "Product {$productId}: {$column} is niet exact deelbaar."
                );
            }

            $result = intdiv($numerator, $weight);

            if ($result % 1000 !== 0) {
                throw new RuntimeException(
                    "Product {$productId}: {$column} bevat onvolledige zakken."
                );
            }
        } else {
            $numerator = $value * $weight;

            if ($numerator % 1000 !== 0) {
                throw new RuntimeException(
                    "Product {$productId}: {$column} kan niet exact worden hersteld."
                );
            }

            $result = intdiv($numerator, 1000);
        }

        return $this->fromThousandths($result);
    }

    private function isBulk(string $name): bool
    {
        return preg_match('/\bbulk\b/i', $name) === 1;
    }

    private function toThousandths(string $quantity): int
    {
        if (!preg_match('/^-?\d+(?:\.\d{1,3})?$/', $quantity)) {
            throw new RuntimeException(
                "Ongeldige hoeveelheid: {$quantity}"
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

        $result = ((int) $whole * 1000) + (int) $fraction;

        return $negative ? -$result : $result;
    }

    private function fromThousandths(int $quantity): string
    {
        $negative = $quantity < 0 ? '-' : '';
        $absolute = abs($quantity);

        return sprintf(
            '%s%d.%03d',
            $negative,
            intdiv($absolute, 1000),
            $absolute % 1000
        );
    }
};
