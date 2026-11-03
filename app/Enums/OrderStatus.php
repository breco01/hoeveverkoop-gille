<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * Nederlandstalige benaming voor de interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Concept',
            self::Pending => 'Ingediend',
            self::Confirmed => 'Bevestigd',
            self::Preparing => 'In voorbereiding',
            self::OutForDelivery => 'Onderweg',
            self::Delivered => 'Geleverd',
            self::Cancelled => 'Geannuleerd',
        };
    }

    /**
     * Toegestane volgende statussen.
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [
                self::Pending,
                self::Cancelled,
            ],

            self::Pending => [
                self::Confirmed,
                self::Cancelled,
            ],

            self::Confirmed => [
                self::Preparing,
                self::Cancelled,
            ],

            self::Preparing => [
                self::OutForDelivery,
                self::Cancelled,
            ],

            self::OutForDelivery => [
                self::Delivered,
            ],

            self::Delivered,
            self::Cancelled => [],
        };
    }

    /**
     * Controleert of een statusovergang toegestaan is.
     */
    public function canTransitionTo(self $status): bool
    {
        return in_array(
            $status,
            $this->allowedTransitions(),
            true
        );
    }

    /**
     * Controleert of de bestelling een eindstatus heeft.
     */
    public function isFinal(): bool
    {
        return in_array(
            $this,
            [self::Delivered, self::Cancelled],
            true
        );
    }
}
