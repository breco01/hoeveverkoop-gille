<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerScheduleException extends Model
{
    protected $fillable = [
        'customer_id',
        'date',
        'type',
        'is_closed',
        'start_time',
        'end_time',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_closed' => 'boolean',
        ];
    }

    /**
     * The business customer this exception belongs to.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Exceptions affecting opening hours.
     */
    public function scopeOpening(Builder $query): Builder
    {
        return $query->where('type', 'opening');
    }

    /**
     * Exceptions affecting delivery availability.
     */
    public function scopeDelivery(Builder $query): Builder
    {
        return $query->where('type', 'delivery');
    }

    /**
     * Exceptions for a specific date.
     */
    public function scopeForDate(
        Builder $query,
        string $date
    ): Builder {
        return $query->whereDate('date', $date);
    }

    /**
     * Exceptions within a date range.
     */
    public function scopeBetweenDates(
        Builder $query,
        string $startDate,
        string $endDate
    ): Builder {
        return $query->whereBetween('date', [
            $startDate,
            $endDate,
        ]);
    }

    /**
     * Exceptions representing a closure.
     */
    public function scopeClosed(Builder $query): Builder
    {
        return $query->where('is_closed', true);
    }
}
