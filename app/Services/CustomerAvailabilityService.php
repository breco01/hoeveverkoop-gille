<?php

namespace App\Services;

use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class CustomerAvailabilityService
{
    /**
     * Determine the effective availability of a customer
     * for a specific date and schedule type.
     *
     * Exceptions always replace the regular weekly schedule.
     *
     * @return array{
     *     date: string,
     *     type: string,
     *     source: string,
     *     is_closed: bool,
     *     intervals: array<int, array{
     *         start_time: string,
     *         end_time: string
     *     }>
     * }
     */
    public function forDate(
        Customer $customer,
        string $date,
        string $type
    ): array {
        if (! in_array($type, ['opening', 'delivery'], true)) {
            throw new InvalidArgumentException(
                'Ongeldig planningstype. Gebruik opening of delivery.'
            );
        }

        $parsedDate = CarbonImmutable::createFromFormat('!Y-m-d', $date);

        if (
            $parsedDate === false ||
            $parsedDate->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Ongeldige datum. Gebruik het formaat YYYY-MM-DD.'
            );
        }

        $dayOfWeek = $parsedDate->dayOfWeekIso;

        /*
         * First check whether an exception exists for this date.
         *
         * Exceptions take priority over the weekly schedule.
         */
        $exceptions = $customer->scheduleExceptions()
            ->whereDate('date', $date)
            ->where('type', $type)
            ->orderBy('start_time')
            ->get();

        if ($exceptions->isNotEmpty()) {
            /*
             * A closure overrides all time intervals.
             */
            if ($exceptions->contains('is_closed', true)) {
                return $this->result(
                    $date,
                    $type,
                    'exception',
                    true,
                    []
                );
            }

            return $this->result(
                $date,
                $type,
                'exception',
                false,
                $this->formatIntervals($exceptions)
            );
        }

        /*
         * No exception exists.
         * Fall back to the regular weekly schedule.
         */
        $weeklySchedules = $customer->weeklySchedules()
            ->where('day_of_week', $dayOfWeek)
            ->where('type', $type)
            ->orderBy('start_time')
            ->get();

        $intervals = $this->formatIntervals($weeklySchedules);

        return $this->result(
            $date,
            $type,
            'weekly',
            count($intervals) === 0,
            $intervals
        );
    }

    /**
     * Determine both opening hours and delivery windows
     * for a specific date.
     *
     * @return array{
     *     date: string,
     *     opening: array<string, mixed>,
     *     delivery: array<string, mixed>
     * }
     */
    public function forDay(
        Customer $customer,
        string $date
    ): array {
        return [
            'date' => $date,
            'opening' => $this->forDate(
                $customer,
                $date,
                'opening'
            ),
            'delivery' => $this->forDate(
                $customer,
                $date,
                'delivery'
            ),
        ];
    }

    /**
     * Normalize database time values to HH:mm.
     *
     * @param Collection<int, mixed> $schedules
     *
     * @return array<int, array{
     *     start_time: string,
     *     end_time: string
     * }>
     */
    private function formatIntervals(Collection $schedules): array
    {
        return $schedules
            ->map(fn($schedule): array => [
                'start_time' => substr(
                    (string) $schedule->start_time,
                    0,
                    5
                ),
                'end_time' => substr(
                    (string) $schedule->end_time,
                    0,
                    5
                ),
            ])
            ->values()
            ->all();
    }

    /**
     * Build a consistent availability response.
     *
     * @param array<int, array{
     *     start_time: string,
     *     end_time: string
     * }> $intervals
     */
    private function result(
        string $date,
        string $type,
        string $source,
        bool $isClosed,
        array $intervals
    ): array {
        return [
            'date' => $date,
            'type' => $type,
            'source' => $source,
            'is_closed' => $isClosed,
            'intervals' => $intervals,
        ];
    }
}
