<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class WeeklyScheduleController extends Controller
{
    /**
     * Display the authenticated customer's weekly schedule.
     */
    public function edit(Request $request): Response
    {
        $customer = $this->customerForUser($request);

        return Inertia::render('customer/weekly-schedule/edit', [
            'customer' => [
                'id' => $customer->id,
                'company_name' => $customer->company_name,
            ],
            'schedules' => $customer->weeklySchedules()
                ->orderBy('day_of_week')
                ->orderBy('type')
                ->orderBy('start_time')
                ->get([
                    'id',
                    'day_of_week',
                    'type',
                    'start_time',
                    'end_time',
                ]),
        ]);
    }

    /**
     * Replace the authenticated customer's weekly schedule.
     */
    public function update(Request $request): RedirectResponse
    {
        $customer = $this->customerForUser($request);

        $validated = $request->validate([
            'schedules' => ['required', 'array', 'max:100'],

            'schedules.*.day_of_week' => [
                'required',
                'integer',
                'between:1,7',
            ],

            'schedules.*.type' => [
                'required',
                'in:opening,delivery',
            ],

            'schedules.*.start_time' => [
                'required',
                'date_format:H:i',
            ],

            'schedules.*.end_time' => [
                'required',
                'date_format:H:i',
            ],
        ]);

        $schedules = $validated['schedules'];

        $this->validateScheduleIntervals($schedules);

        DB::transaction(function () use ($customer, $schedules) {
            $customer->weeklySchedules()->delete();

            if (count($schedules) > 0) {
                $customer->weeklySchedules()->createMany($schedules);
            }

            // De klant heeft zijn weekplanning expliciet bevestigd.
            // Ook een lege planning kan bewust worden opgeslagen.
            $customer->forceFill([
                'weekly_schedule_confirmed_at' => now(),
                'schedule_reminder_snoozed_until' => null,
            ])->save();
        });


        return redirect()
            ->back()
            ->with(
                'success',
                'Openingsuren en levervensters succesvol opgeslagen.'
            );
    }

    /**
     * Retrieve the customer linked to the authenticated user.
     */
    private function customerForUser(Request $request): Customer
    {
        $user = $request->user();

        abort_unless(
            $user !== null &&
                $user->hasRole('customer') &&
                $user->customer_id !== null,
            403,
            'Je hebt geen toegang tot dit klantenprofiel.'
        );

        $customer = Customer::query()
            ->whereKey($user->customer_id)
            ->where('is_active', true)
            ->first();

        abort_unless(
            $customer !== null,
            403,
            'Je zakelijke klantaccount is niet actief.'
        );

        return $customer;
    }

    /**
     * Validate time intervals and prevent overlapping schedules.
     *
     * Multiple intervals are allowed per day and type.
     * An empty schedule means no hours have been specified.
     */
    private function validateScheduleIntervals(array $schedules): void
    {
        $grouped = [];

        foreach ($schedules as $index => $schedule) {
            $start = $schedule['start_time'];
            $end = $schedule['end_time'];

            if ($start >= $end) {
                throw ValidationException::withMessages([
                    "schedules.{$index}.end_time" =>
                    'De eindtijd moet later zijn dan de begintijd.',
                ]);
            }

            $key = $schedule['day_of_week'] . ':' . $schedule['type'];

            $grouped[$key][] = [
                'index' => $index,
                'start' => $start,
                'end' => $end,
            ];
        }

        foreach ($grouped as $intervals) {
            usort(
                $intervals,
                fn(array $a, array $b) =>
                strcmp($a['start'], $b['start'])
            );

            $previousEnd = null;

            foreach ($intervals as $interval) {
                if (
                    $previousEnd !== null &&
                    $interval['start'] < $previousEnd
                ) {
                    throw ValidationException::withMessages([
                        "schedules.{$interval['index']}.start_time" =>
                        'Dit tijdsblok overlapt met een ander tijdsblok.',
                    ]);
                }

                $previousEnd = $interval['end'];
            }
        }
    }
}
