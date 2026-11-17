<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CrateType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CrateTypeController extends Controller
{
    /**
     * Overzicht van alle baktypes.
     */
    public function index(): Response
    {
        $crateTypes = CrateType::query()
            ->withCount('products')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/crate-types/index', [
            'crateTypes' => $crateTypes,
        ]);
    }

    /**
     * Formulier om een nieuw baktype aan te maken.
     */
    public function create(): Response
    {
        return Inertia::render('admin/crate-types/create');
    }

    /**
     * Nieuw baktype opslaan.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('crate_types', 'name'),
            ],
            'deposit' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
                'max:99999999.99',
            ],
            'is_active' => [
                'required',
                'boolean',
            ],
        ]);

        CrateType::create([
            'name' => trim($validated['name']),
            'deposit_cents' => $this->toCents($validated['deposit']),
            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route('admin.crate-types.index')
            ->with('success', 'Het baktype is succesvol aangemaakt.');
    }

    /**
     * Formulier om een bestaand baktype te bewerken.
     */
    public function edit(CrateType $crateType): Response
    {
        $crateType->loadCount('products');

        $products = $crateType->products()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'image_path',
                'is_active',
            ])
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'image_url' => $product->image_path
                        ? asset('storage/' . $product->image_path)
                        : null,
                    'is_active' => $product->is_active,
                ];
            });

        return Inertia::render('admin/crate-types/edit', [
            'crateType' => $crateType,
            'products' => $products,
        ]);
    }

    /**
     * Bestaand baktype bijwerken.
     */
    public function update(
        Request $request,
        CrateType $crateType
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('crate_types', 'name')
                    ->ignore($crateType->id),
            ],
            'deposit' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
                'max:99999999.99',
            ],
            'is_active' => [
                'required',
                'boolean',
            ],
        ]);

        $crateType->update([
            'name' => trim($validated['name']),
            'deposit_cents' => $this->toCents($validated['deposit']),
            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route('admin.crate-types.index')
            ->with('success', 'Het baktype is succesvol bijgewerkt.');
    }

    /**
     * Een baktype verwijderen als er geen producten aan gekoppeld zijn.
     */
    public function destroy(CrateType $crateType): RedirectResponse
    {
        if ($crateType->products()->exists()) {
            return redirect()
                ->route('admin.crate-types.index')
                ->with(
                    'error',
                    'Dit baktype is gekoppeld aan producten en kan niet verwijderd worden. Deactiveer het baktype in plaats daarvan.'
                );
        }

        $crateType->delete();

        return redirect()
            ->route('admin.crate-types.index')
            ->with('success', 'Het baktype is succesvol verwijderd.');
    }

    /**
     * Zet een bedrag in euro om naar eurocenten.
     */
    private function toCents(int|float|string $amount): int
    {
        $normalized = number_format((float) $amount, 2, '.', '');

        [$euros, $cents] = explode('.', $normalized);

        return ((int) $euros * 100) + (int) $cents;
    }
}
