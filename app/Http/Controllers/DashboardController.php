<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        return match ($user->role?->name) {
            'customer' => redirect()->route('customer.dashboard'),
            'admin' => redirect()->route('admin.dashboard'),
            'driver' => redirect()->route('driver.dashboard'),
            'system_admin' => redirect()->route('system.dashboard'),
            default => abort(403, 'Er is geen geldige gebruikersrol ingesteld.'),
        };
    }
}
