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
        Schema::create('customer_delivery_zone', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->cascadeOnDelete();

            $table->foreignId('delivery_zone_id')
                ->constrained('delivery_zones')
                ->cascadeOnDelete();

            $table->timestamps();

            // Een klant kan slechts één keer aan dezelfde zone gekoppeld zijn.
            $table->unique(
                ['customer_id', 'delivery_zone_id'],
                'customer_delivery_zone_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_delivery_zone');
    }
};
