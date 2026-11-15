<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'crate_type_id',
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
            'crate_type_id' => 'integer',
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
     * The crate type used to deliver this product.
     *
     * Each product has one crate type.
     * The crate type determines the deposit per crate.
     */
    public function crateType(): BelongsTo
    {
        return $this->belongsTo(
            CrateType::class,
            'crate_type_id'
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
     * Determine whether this product can be ordered.
     *
     * A product must:
     * - Be active.
     * - Belong to an active category.
     * - Have a positive price.
     * - Have a valid crate quantity.
     * - Have an active crate type.
     */
    public function isOrderable(): bool
    {
        if (! $this->is_active || (float) $this->price <= 0) {
            return false;
        }

        if (! $this->category?->is_active) {
            return false;
        }

        if (! $this->crateType?->is_active) {
            return false;
        }

        return match ($this->stock_unit) {
            'package' => $this->packages_per_crate !== null
                && $this->packages_per_crate > 0,

            'kg' => $this->kg_per_crate !== null
                && (float) $this->kg_per_crate > 0,

            default => false,
        };
    }

    /**
     * Scope a query to products that can be ordered.
     *
     * Uses the same conditions as isOrderable().
     */
    public function scopeOrderable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('price', '>', 0)
            ->whereHas('category', function (Builder $query) {
                $query->where('is_active', true);
            })
            ->whereHas('crateType', function (Builder $query) {
                $query->where('is_active', true);
            })
            ->where(function (Builder $query) {
                $query
                    ->where(function (Builder $query) {
                        $query
                            ->where('stock_unit', 'package')
                            ->where('packages_per_crate', '>', 0);
                    })
                    ->orWhere(function (Builder $query) {
                        $query
                            ->where('stock_unit', 'kg')
                            ->where('kg_per_crate', '>', 0);
                    });
            });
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
