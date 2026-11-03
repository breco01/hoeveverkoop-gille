<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            // Bijbehorende bestelling
            $table->foreignId('order_id')
                ->constrained()
                ->cascadeOnDelete();

            // Besteld product
            $table->foreignId('product_id')
                ->constrained()
                ->restrictOnDelete();

            // Momentopname van de productgegevens
            $table->string('product_name');
            $table->string('product_sku')->nullable();

            // Bestelde hoeveelheid
            $table->decimal('quantity', 12, 3);

            // Eenheid waarin de voorraad wordt bijgehouden
            // 'package' = zakken, 'kg' = kilogrammen
            $table->string('stock_unit', 20);

            // Gewicht per verpakking in kilogram
            // Bijvoorbeeld 2.500 voor een zak van 2,5 kg
            $table->decimal('unit_quantity', 12, 3)->nullable();

            // Vastgelegde verkoopprijs per besteleenheid
            $table->decimal('unit_price', 12, 2);

            // Totaalprijs van deze bestellijn
            $table->decimal('total_price', 12, 2);

            $table->timestamps();

            // Index voor het ophalen van bestellijnen
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
