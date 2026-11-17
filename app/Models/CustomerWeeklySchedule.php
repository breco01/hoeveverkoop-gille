<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerWeeklySchedule extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'customer_id',
        'day_of_week',
        'type',
        'start_time',
        'end_time',
    ];

    /**
     * Attribute type casting.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
        ];
    }

    /**
     * The customer this schedule belongs to.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Scope for opening hours.
     */
    public function scopeOpening($query)
    {
        return $query->where('type', 'opening');
    }

    /**
     * Scope for delivery windows.
     */
    public function scopeDelivery($query)
    {
        return $query->where('type', 'delivery');
    }

    /**
     * Scope for a specific weekday.
     *
     * Monday = 1, Sunday = 7.
     */
    public function scopeForDay($query, int $day)
    {
        return $query->where('day_of_week', $day);
    }
}
