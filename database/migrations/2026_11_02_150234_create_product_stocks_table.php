<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_stocks', function (Blueprint $table) {
            $table->id();

            // Elk product heeft maximaal één voorraadrecord.
            $table->foreignId('product_id')
                ->unique()
                ->constrained('products')
                ->cascadeOnDelete();

            // Fysiek aanwezige voorraad.
            $table->decimal('quantity', 12, 3)->default(0);

            // Voorraad gereserveerd voor bestellingen.
            $table->decimal('reserved_quantity', 12, 3)->default(0);

            // Waarschuwingsdrempel voor lage voorraad.
            $table->decimal('minimum_quantity', 12, 3)->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_stocks');
    }
};
