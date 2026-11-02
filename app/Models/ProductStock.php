<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductStock extends Model
{
    /**
     * Velden die via mass assignment ingevuld mogen worden.
     */
    protected $fillable = [
        'product_id',
        'quantity',
        'reserved_quantity',
        'minimum_quantity',
    ];

    /**
     * Automatische typeconversies.
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'reserved_quantity' => 'decimal:3',
            'minimum_quantity' => 'decimal:3',
        ];
    }

    /**
     * Het product waartoe deze voorraad behoort.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Bereken de beschikbare voorraad.
     *
     * Beschikbaar = fysieke voorraad - gereserveerde voorraad.
     */
    protected function availableQuantity(): Attribute
    {
        return Attribute::make(
            get: fn(): float => round(
                (float) $this->quantity - (float) $this->reserved_quantity,
                3
            ),
        );
    }

    /**
     * Controleer of de beschikbare voorraad laag is.
     *
     * Een minimumvoorraad van 0 schakelt waarschuwingen uit.
     */
    protected function isLowStock(): Attribute
    {
        return Attribute::make(
            get: fn(): bool =>
            (float) $this->minimum_quantity > 0
                && $this->available_quantity <= (float) $this->minimum_quantity,
        );
    }

    /**
     * Controleer of het product geen beschikbare voorraad meer heeft.
     */
    protected function isOutOfStock(): Attribute
    {
        return Attribute::make(
            get: fn(): bool => $this->available_quantity <= 0,
        );
    }
}
