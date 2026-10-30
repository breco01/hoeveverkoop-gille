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
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            // Product category
            $table->foreignId('product_category_id')
                ->constrained('product_categories')
                ->restrictOnDelete();

            // General product information
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku', 100)->nullable()->unique();

            $table->text('description')->nullable();

            // Sales unit and quantity
            $table->string('unit', 50);
            $table->decimal('unit_quantity', 10, 3)->default(1);

            // Product price in EUR
            $table->decimal('price', 10, 2);

            // Product image
            $table->string('image_path')->nullable();

            // Display and availability
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Indexes
            $table->index(['product_category_id', 'is_active']);
            $table->index(['is_active', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};