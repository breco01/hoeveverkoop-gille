<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerIsActive
{
    /**
     * Block access for users belonging to inactive business customers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasRole('customer')) {
            $customer = $user->customer()->first();

            if (!$customer || !$customer->is_active) {
                auth()->guard('web')->logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('login')
                    ->withErrors([
                        'email' => 'Je account is niet langer actief. Neem contact op met Hoeveverkoop Gille.',
                    ]);
            }
        }

        return $next($request);
    }
}