<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScheduleReminderController extends Controller
{
    /**
     * Postpone the weekly schedule reminder for 24 hours.
     */
    public function snooze(Request $request): RedirectResponse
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

        // Een bevestigde planning hoeft niet meer uitgesteld te worden.
        if ($customer->weekly_schedule_confirmed_at === null) {
            $customer->forceFill([
                'schedule_reminder_snoozed_until' => now()->addDay(),
            ])->save();
        }

        return redirect()->route('customer.dashboard');
    }
}
