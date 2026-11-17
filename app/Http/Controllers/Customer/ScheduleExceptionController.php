<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerScheduleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleExceptionController extends Controller
{
    /**
     * Display the customer's schedule exceptions.
     */
    public function index(Request $request): Response
    {
        $customer = $this->resolveCustomer($request);

        $exceptions = $customer->scheduleExceptions()
            ->orderBy('date')
            ->orderBy('type')
            ->orderBy('start_time')
            ->get();

        return Inertia::render(
            'customer/schedule-exceptions/index',
            [
                'customer' => [
                    'id' => $customer->id,
                    'company_name' => $customer->company_name,
                ],
                'exceptions' => $exceptions,
            ]
        );
    }

    /**
     * Store a new schedule exception or date range.
     */
    public function store(Request $request): RedirectResponse
    {
        $customer = $this->resolveCustomer($request);

        $validated = $request->validate([
            'start_date' => [
                'required',
                'date_format:Y-m-d',
            ],
            'end_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
            ],
            'type' => [
                'required',
                'in:opening,delivery',
            ],
            'is_closed' => [
                'required',
                'boolean',
            ],
            'start_time' => [
                'nullable',
                'date_format:H:i',
                'required_if:is_closed,false',
                'prohibited_if:is_closed,true',
            ],
            'end_time' => [
                'nullable',
                'date_format:H:i',
                'required_if:is_closed,false',
                'prohibited_if:is_closed,true',
                'after:start_time',
            ],
            'reason' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $startDate = Carbon::createFromFormat(
            '!Y-m-d',
            $validated['start_date']
        );

        $endDate = Carbon::createFromFormat(
            '!Y-m-d',
            $validated['end_date']
        );

        if ($startDate->diffInDays($endDate) > 365) {
            throw ValidationException::withMessages([
                'end_date' => 'Een periode mag maximaal 366 kalenderdagen omvatten.',
            ]);
        }

        $isClosed = (bool) $validated['is_closed'];

        $startTime = $isClosed
            ? null
            : $validated['start_time'];

        $endTime = $isClosed
            ? null
            : $validated['end_time'];

        DB::transaction(function () use (
            $customer,
            $validated,
            $startDate,
            $endDate,
            $isClosed,
            $startTime,
            $endTime
        ): void {
            $dates = [];

            for (
                $date = $startDate->copy();
                $date->lte($endDate);
                $date->addDay()
            ) {
                $dates[] = $date->toDateString();
            }

            $existingExceptions = $customer
                ->scheduleExceptions()
                ->whereBetween('date', [
                    $startDate->toDateString(),
                    $endDate->toDateString(),
                ])
                ->where('type', $validated['type'])
                ->lockForUpdate()
                ->get()
                ->groupBy(
                    fn(CustomerScheduleException $exception) =>
                    $exception->date->toDateString()
                );

            foreach ($dates as $date) {
                $existingForDate = $existingExceptions
                    ->get($date, collect());

                foreach ($existingForDate as $existing) {
                    if ($isClosed || $existing->is_closed) {
                        throw ValidationException::withMessages([
                            'start_date' =>
                            "Er bestaat al een tegenstrijdige uitzondering op {$date}.",
                        ]);
                    }

                    if (
                        $startTime < $existing->end_time &&
                        $endTime > $existing->start_time
                    ) {
                        throw ValidationException::withMessages([
                            'start_time' =>
                            "Het tijdsblok overlapt met een bestaande uitzondering op {$date}.",
                        ]);
                    }
                }
            }

            foreach ($dates as $date) {
                $customer->scheduleExceptions()->create([
                    'date' => $date,
                    'type' => $validated['type'],
                    'is_closed' => $isClosed,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'reason' => $validated['reason'] ?? null,
                ]);
            }
        });

        return redirect()
            ->route('customer.schedule-exceptions.index')
            ->with(
                'success',
                'De uitzonderlijke planning is succesvol opgeslagen.'
            );
    }

    /**
     * Delete an existing schedule exception.
     */
    public function destroy(
        Request $request,
        CustomerScheduleException $scheduleException
    ): RedirectResponse {
        $customer = $this->resolveCustomer($request);

        if ($scheduleException->customer_id !== $customer->id) {
            abort(404);
        }

        $scheduleException->delete();

        return redirect()
            ->route('customer.schedule-exceptions.index')
            ->with(
                'success',
                'De uitzondering is succesvol verwijderd.'
            );
    }

    /**
     * Resolve the active business customer of the authenticated user.
     */
    private function resolveCustomer(Request $request): Customer
    {
        $user = $request->user();

        abort_unless(
            $user !== null &&
                $user->hasRole('customer') &&
                $user->customer_id !== null,
            403
        );

        $customer = Customer::findOrFail($user->customer_id);

        abort_unless($customer->is_active, 403);

        return $customer;
    }
}
