<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Services\CustomerAvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CustomerAvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private CustomerAvailabilityService $availabilityService;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->availabilityService = app(
            CustomerAvailabilityService::class
        );

        $this->customer = Customer::query()->create([
            'company_name' => 'Pivelo Testklant',
            'contact_name' => 'Testklant Pivelo',
            'email' => 'testklant@example.com',
            'billing_country' => 'BE',
            'delivery_country' => 'BE',
            'is_active' => true,
        ]);
    }

    public function test_regular_weekly_opening_hours_are_used_without_exception(): void
    {
        $this->addWeeklySchedule(5, 'opening', '08:00', '20:00');

        $result = $this->availabilityService->forDate(
            $this->customer,
            '2026-12-25',
            'opening'
        );

        $this->assertSame('weekly', $result['source']);
        $this->assertFalse($result['is_closed']);

        $this->assertSame([
            [
                'start_time' => '08:00',
                'end_time' => '20:00',
            ],
        ], $result['intervals']);
    }

    public function test_exceptional_closure_overrides_weekly_opening_hours(): void
    {
        $this->addWeeklySchedule(5, 'opening', '08:00', '20:00');

        $this->addException(
            '2026-12-25',
            'opening',
            true,
            null,
            null,
            'Kerstdag'
        );

        $result = $this->availabilityService->forDate(
            $this->customer,
            '2026-12-25',
            'opening'
        );

        $this->assertSame('exception', $result['source']);
        $this->assertTrue($result['is_closed']);
        $this->assertSame([], $result['intervals']);
    }

    public function test_exceptional_hours_replace_regular_hours_completely(): void
    {
        $this->addWeeklySchedule(5, 'opening', '08:00', '20:00');

        $this->addException(
            '2026-12-25',
            'opening',
            false,
            '10:00',
            '14:00'
        );

        $result = $this->availabilityService->forDate(
            $this->customer,
            '2026-12-25',
            'opening'
        );

        $this->assertSame('exception', $result['source']);
        $this->assertFalse($result['is_closed']);

        $this->assertSame([
            [
                'start_time' => '10:00',
                'end_time' => '14:00',
            ],
        ], $result['intervals']);
    }

    public function test_opening_exceptions_do_not_affect_delivery_windows(): void
    {
        $this->addWeeklySchedule(5, 'opening', '08:00', '20:00');
        $this->addWeeklySchedule(5, 'delivery', '07:00', '19:30');

        $this->addException(
            '2026-12-25',
            'opening',
            true,
            null,
            null,
            'Kerstdag'
        );

        $result = $this->availabilityService->forDay(
            $this->customer,
            '2026-12-25'
        );

        $this->assertSame('2026-12-25', $result['date']);

        $this->assertSame(
            'exception',
            $result['opening']['source']
        );

        $this->assertTrue(
            $result['opening']['is_closed']
        );

        $this->assertSame(
            [],
            $result['opening']['intervals']
        );

        $this->assertSame(
            'weekly',
            $result['delivery']['source']
        );

        $this->assertFalse(
            $result['delivery']['is_closed']
        );

        $this->assertSame([
            [
                'start_time' => '07:00',
                'end_time' => '19:30',
            ],
        ], $result['delivery']['intervals']);
    }

    public function test_day_without_schedules_has_no_available_intervals(): void
    {
        $result = $this->availabilityService->forDate(
            $this->customer,
            '2026-12-25',
            'opening'
        );

        $this->assertSame('weekly', $result['source']);
        $this->assertTrue($result['is_closed']);
        $this->assertSame([], $result['intervals']);
    }

    public function test_multiple_exceptional_intervals_are_preserved(): void
    {
        $this->addWeeklySchedule(5, 'opening', '08:00', '20:00');

        $this->addException(
            '2026-12-25',
            'opening',
            false,
            '09:00',
            '12:00'
        );

        $this->addException(
            '2026-12-25',
            'opening',
            false,
            '13:00',
            '17:00'
        );

        $result = $this->availabilityService->forDate(
            $this->customer,
            '2026-12-25',
            'opening'
        );

        $this->assertSame('exception', $result['source']);
        $this->assertFalse($result['is_closed']);

        $this->assertSame([
            [
                'start_time' => '09:00',
                'end_time' => '12:00',
            ],
            [
                'start_time' => '13:00',
                'end_time' => '17:00',
            ],
        ], $result['intervals']);
    }

    public function test_invalid_schedule_type_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->availabilityService->forDate(
            $this->customer,
            '2026-12-25',
            'invalid'
        );
    }

    /**
     * Create a recurring weekly schedule for the test customer.
     */
    private function addWeeklySchedule(
        int $dayOfWeek,
        string $type,
        string $startTime,
        string $endTime
    ): void {
        $this->customer->weeklySchedules()->create([
            'day_of_week' => $dayOfWeek,
            'type' => $type,
            'start_time' => $startTime,
            'end_time' => $endTime,
        ]);
    }

    /**
     * Create a date-specific exception for the test customer.
     */
    private function addException(
        string $date,
        string $type,
        bool $isClosed,
        ?string $startTime,
        ?string $endTime,
        ?string $reason = null
    ): void {
        $this->customer->scheduleExceptions()->create([
            'date' => $date,
            'type' => $type,
            'is_closed' => $isClosed,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'reason' => $reason,
        ]);
    }
}
