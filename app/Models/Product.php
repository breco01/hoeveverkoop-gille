<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    /**
     * Attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'product_category_id',
        'name',
        'slug',
        'sku',
        'description',
        'unit',
        'unit_quantity',
        'stock_unit',
        'price',
        'image_path',
        'sort_order',
        'is_active',
        'packages_per_crate',
        'kg_per_crate',
    ];

    /**
     * Attributes automatically included in JSON responses.
     *
     * @var list<string>
     */
    protected $appends = [
        'image_url',
    ];

    /**
     * Attribute type casting.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_category_id' => 'integer',
            'unit_quantity' => 'decimal:3',
            'price' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'packages_per_crate' => 'integer',
            'kg_per_crate' => 'decimal:3',
        ];
    }

    /**
     * The category this product belongs to.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(
            ProductCategory::class,
            'product_category_id'
        );
    }

    /**
     * The current stock record for this product.
     *
     * Each product can have a maximum of one stock record.
     */
    public function stock(): HasOne
    {
        return $this->hasOne(ProductStock::class);
    }

    /**
     * The stock movement history for this product.
     *
     * Each product can have multiple stock movements.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Get the human-readable stock unit.
     *
     * Packaged products are managed per package.
     * Bulk products are managed in kilograms.
     */
    protected function stockUnitLabel(): Attribute
    {
        return Attribute::get(
            fn(): string => match ($this->stock_unit) {
                'package' => 'zakken',
                'kg' => 'kg',
                default => 'eenheden',
            }
        );
    }

    /**
     * Get the public URL of the product image.
     *
     * Returns null when the product has no image.
     *
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(
            fn(): ?string => $this->image_path
                ? Storage::url($this->image_path)
                : null
        );
    }
}
