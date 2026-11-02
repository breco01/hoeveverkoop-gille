<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    /**
     * Mogelijke types voorraadwijzigingen.
     */
    public const TYPE_ADDITION = 'addition';
    public const TYPE_REMOVAL = 'removal';
    public const TYPE_CORRECTION = 'correction';
    public const TYPE_RESERVATION = 'reservation';
    public const TYPE_RELEASE = 'release';
    public const TYPE_FULFILLMENT = 'fulfillment';

    /**
     * Velden die via mass assignment ingevuld mogen worden.
     */
    protected $fillable = [
        'product_id',
        'user_id',
        'type',
        'quantity_change',
        'reserved_quantity_change',
        'quantity_before',
        'quantity_after',
        'reserved_quantity_before',
        'reserved_quantity_after',
        'reason',
        'reference_type',
        'reference_id',
    ];

    /**
     * Automatische typeconversies.
     */
    protected function casts(): array
    {
        return [
            'quantity_change' => 'decimal:3',
            'reserved_quantity_change' => 'decimal:3',
            'quantity_before' => 'decimal:3',
            'quantity_after' => 'decimal:3',
            'reserved_quantity_before' => 'decimal:3',
            'reserved_quantity_after' => 'decimal:3',
        ];
    }

    /**
     * Product waarop deze voorraadwijziging betrekking heeft.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Gebruiker die de voorraadwijziging heeft uitgevoerd.
     *
     * Kan null zijn bij automatische systeemacties.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Optionele verwijzing naar een gerelateerd model.
     *
     * Bijvoorbeeld een bestelling.
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Geef een leesbare Nederlandstalige omschrijving
     * van het type voorraadwijziging.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_ADDITION => 'Voorraad toegevoegd',
            self::TYPE_REMOVAL => 'Voorraad verwijderd',
            self::TYPE_CORRECTION => 'Voorraadcorrectie',
            self::TYPE_RESERVATION => 'Voorraad gereserveerd',
            self::TYPE_RELEASE => 'Reservering vrijgegeven',
            self::TYPE_FULFILLMENT => 'Bestelling verwerkt',
            default => 'Onbekende voorraadwijziging',
        };
    }
}
