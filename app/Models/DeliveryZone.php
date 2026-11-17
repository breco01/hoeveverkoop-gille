<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryZone extends Model
{
    use HasFactory;

    /**
     * Attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    /**
     * Attribute type casting.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * The customers assigned to this delivery zone.
     *
     * A delivery zone can contain multiple customers,
     * and a customer can belong to multiple delivery zones.
     */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(
            Customer::class,
            'customer_delivery_zone',
            'delivery_zone_id',
            'customer_id'
        )->withTimestamps();
    }

    /**
     * The delivery slots scheduled for this delivery zone.
     */
    public function deliverySlots(): HasMany
    {
        return $this->hasMany(DeliverySlot::class);
    }
}
