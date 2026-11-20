<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerDashboardController extends Controller
{
    /**
     * Display the customer dashboard and determine whether
     * the weekly schedule reminder should be shown.
     */
    public function __invoke(Request $request): Response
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

        // Een bevestigde planning vereist geen herinnering.
        $scheduleConfirmed =
            $customer->weekly_schedule_confirmed_at !== null;

        // Controleer of de klant de herinnering heeft uitgesteld.
        $reminderSnoozed =
            $customer->schedule_reminder_snoozed_until?->isFuture()
            ?? false;

        return Inertia::render('customer/dashboard', [
            'scheduleReminder' => [
                'shouldShow' => !$scheduleConfirmed && !$reminderSnoozed,
                'isConfirmed' => $scheduleConfirmed,
                'snoozedUntil' => $customer
                    ->schedule_reminder_snoozed_until
                    ?->toIso8601String(),
            ],
        ]);
    }
}
