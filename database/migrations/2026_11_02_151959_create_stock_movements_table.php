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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            // Product waarop de voorraadwijziging betrekking heeft.
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            // Gebruiker die de wijziging heeft uitgevoerd.
            // Null is toegestaan voor automatische systeemacties.
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Type voorraadwijziging.
            // Bijvoorbeeld: addition, removal, correction,
            // reservation, release of fulfillment.
            $table->string('type', 30);

            // Verschil in fysieke voorraad.
            // Positief = toevoeging, negatief = vermindering.
            $table->decimal('quantity_change', 12, 3)->default(0);

            // Verschil in gereserveerde voorraad.
            $table->decimal('reserved_quantity_change', 12, 3)
                ->default(0);

            // Fysieke voorraad vóór en na de wijziging.
            $table->decimal('quantity_before', 12, 3);
            $table->decimal('quantity_after', 12, 3);

            // Gereserveerde voorraad vóór en na de wijziging.
            $table->decimal('reserved_quantity_before', 12, 3);
            $table->decimal('reserved_quantity_after', 12, 3);

            // Optionele reden of opmerking.
            $table->text('reason')->nullable();

            // Optionele verwijzing naar een gerelateerde actie.
            // Bijvoorbeeld een bestelling of voorraadcorrectie.
            $table->nullableMorphs('reference');

            $table->timestamps();

            // Indexen voor het opzoeken van de historiek.
            $table->index(['product_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
