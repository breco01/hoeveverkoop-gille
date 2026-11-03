<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('packages_per_crate')->nullable();
        });

        // Bestaande producten van 5 kg: 4 zakken per bak.
        DB::table('products')
            ->where('stock_unit', 'package')
            ->where('unit_quantity', 5)
            ->update([
                'packages_per_crate' => 4,
            ]);

        // Bestaande producten van 2,5 kg: 6 zakken per bak.
        DB::table('products')
            ->where('stock_unit', 'package')
            ->where('unit_quantity', 2.5)
            ->update([
                'packages_per_crate' => 6,
            ]);

        // Producten van 1 kg blijven voorlopig configureerbaar.
        // Bulkproducten hebben geen bakken.
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('packages_per_crate');
        });
    }
};
