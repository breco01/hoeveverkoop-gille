<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'company_name',
        'vat_number',
        'contact_name',
        'email',
        'phone',
        'billing_street',
        'billing_number',
        'billing_postal_code',
        'billing_city',
        'billing_country',
        'delivery_street',
        'delivery_number',
        'delivery_postal_code',
        'delivery_city',
        'delivery_country',
        'delivery_instructions',
        'is_active',
    ];


    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'weekly_schedule_confirmed_at' => 'datetime',
            'schedule_reminder_snoozed_until' => 'datetime',
        ];
    }


    /**
     * The user accounts associated with this customer.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * The delivery zones assigned to this customer.
     *
     * A customer can belong to multiple delivery zones,
     * and a delivery zone can contain multiple customers.
     */
    public function deliveryZones(): BelongsToMany
    {
        return $this->belongsToMany(
            DeliveryZone::class,
            'customer_delivery_zone',
            'customer_id',
            'delivery_zone_id'
        )->withTimestamps();
    }

    /**
     * The weekly opening hours and delivery windows of this customer.
     *
     * Each customer can define multiple time slots per weekday.
     */
    public function weeklySchedules(): HasMany
    {
        return $this->hasMany(CustomerWeeklySchedule::class);
    }

    /**
     * Exceptional opening hours, closures and delivery windows.
     *
     * These exceptions apply to specific calendar dates and can
     * override the customer's regular weekly schedule.
     *
     * Examples:
     * - Public holidays
     * - Annual leave
     * - Exceptional closures
     * - Modified opening hours
     * - Modified delivery availability
     */
    public function scheduleExceptions(): HasMany
    {
        return $this->hasMany(CustomerScheduleException::class);
    }
}
