<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    /**
     * Display a listing of business customers.
     */

    /**
     * Display a searchable listing of business customers.
     */
    public function index(Request $request): Response
    {
        $search = trim($request->query('search', ''));

        $customers = Customer::query()
            ->withCount('users')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('company_name', 'like', "%{$search}%")
                        ->orWhere('contact_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('company_name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/customers/index', [
            'customers' => $customers,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Show the form for creating a new business customer.
     */
    public function create(): Response
    {
        return Inertia::render('admin/customers/create');
    }

    /**
     * Store a newly created business customer.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'vat_number' => ['nullable', 'string', 'max:30'],
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],

            'billing_street' => ['nullable', 'string', 'max:255'],
            'billing_number' => ['nullable', 'string', 'max:50'],
            'billing_postal_code' => ['nullable', 'string', 'max:20'],
            'billing_city' => ['nullable', 'string', 'max:255'],
            'billing_country' => ['required', 'string', 'size:2'],

            'delivery_street' => ['nullable', 'string', 'max:255'],
            'delivery_number' => ['nullable', 'string', 'max:50'],
            'delivery_postal_code' => ['nullable', 'string', 'max:20'],
            'delivery_city' => ['nullable', 'string', 'max:255'],
            'delivery_country' => ['required', 'string', 'size:2'],
            'delivery_instructions' => ['nullable', 'string', 'max:2000'],

            'is_active' => ['required', 'boolean'],
        ]);

        Customer::create($validated);

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'De zakelijke klant is succesvol aangemaakt.');
    }

    /**
     * Show the form for editing an existing business customer.
     */
    public function edit(Customer $customer): Response
    {
        return Inertia::render('admin/customers/edit', [
            'customer' => $customer,
        ]);
    }

    /**
     * Update an existing business customer.
     */
    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'vat_number' => ['nullable', 'string', 'max:30'],
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],

            'billing_street' => ['nullable', 'string', 'max:255'],
            'billing_number' => ['nullable', 'string', 'max:50'],
            'billing_postal_code' => ['nullable', 'string', 'max:20'],
            'billing_city' => ['nullable', 'string', 'max:255'],
            'billing_country' => ['required', 'string', 'size:2'],

            'delivery_street' => ['nullable', 'string', 'max:255'],
            'delivery_number' => ['nullable', 'string', 'max:50'],
            'delivery_postal_code' => ['nullable', 'string', 'max:20'],
            'delivery_city' => ['nullable', 'string', 'max:255'],
            'delivery_country' => ['required', 'string', 'size:2'],
            'delivery_instructions' => ['nullable', 'string', 'max:2000'],

            'is_active' => ['required', 'boolean'],
        ]);

        $customer->update($validated);

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'De klantgegevens zijn succesvol bijgewerkt.');
    }
}
