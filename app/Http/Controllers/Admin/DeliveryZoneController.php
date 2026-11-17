<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DeliveryZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryZoneController extends Controller
{
    /**
     * Display all delivery zones.
     */
    public function index(): Response
    {
        $zones = DeliveryZone::query()
            ->withCount(['customers', 'deliverySlots'])
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/delivery-zones/index', [
            'zones' => $zones,
        ]);
    }

    /**
     * Show the form for creating a delivery zone.
     */
    public function create(): Response
    {
        return Inertia::render('admin/delivery-zones/create', [
            'customers' => $this->availableCustomers(),
        ]);
    }

    /**
     * Store a newly created delivery zone.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->validationRules());

        DB::transaction(function () use ($validated) {
            $zone = DeliveryZone::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

            $zone->customers()->sync($validated['customer_ids'] ?? []);
        });

        return redirect()
            ->route('admin.delivery-zones.index')
            ->with('success', 'Leverzone succesvol aangemaakt.');
    }

    /**
     * Show the form for editing a delivery zone.
     */
    public function edit(DeliveryZone $deliveryZone): Response
    {
        $deliveryZone->load('customers:id');

        return Inertia::render('admin/delivery-zones/edit', [
            'zone' => $deliveryZone,
            'customers' => $this->availableCustomers(),
        ]);
    }

    /**
     * Update an existing delivery zone.
     */
    public function update(
        Request $request,
        DeliveryZone $deliveryZone
    ): RedirectResponse {
        $validated = $request->validate($this->validationRules());

        DB::transaction(function () use ($deliveryZone, $validated) {
            $deliveryZone->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

            $deliveryZone->customers()->sync(
                $validated['customer_ids'] ?? []
            );
        });

        return redirect()
            ->route('admin.delivery-zones.index')
            ->with('success', 'Leverzone succesvol bijgewerkt.');
    }

    /**
     * Delete a delivery zone if it has no delivery slots.
     */
    public function destroy(DeliveryZone $deliveryZone): RedirectResponse
    {
        if ($deliveryZone->deliverySlots()->exists()) {
            return back()->with(
                'error',
                'Deze leverzone heeft al levermomenten en kan niet verwijderd worden.'
            );
        }

        $deliveryZone->delete();

        return redirect()
            ->route('admin.delivery-zones.index')
            ->with('success', 'Leverzone succesvol verwijderd.');
    }

    /**
     * Get customers available for zone assignment.
     */
    private function availableCustomers()
    {
        return Customer::query()
            ->select('id', 'company_name', 'is_active')
            ->orderBy('company_name')
            ->get();
    }

    /**
     * Validation rules for creating and updating zones.
     */
    private function validationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'customer_ids' => ['sometimes', 'array'],
            'customer_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('customers', 'id'),
            ],
        ];
    }
}
