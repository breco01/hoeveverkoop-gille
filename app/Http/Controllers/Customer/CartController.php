<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    private const SESSION_KEY = 'customer_cart';

    private const MAX_CRATES_PER_PRODUCT = 999;

    /**
     * Toon het winkelmandje.
     */
    public function index(Request $request): Response
    {
        $cart = $this->getCart($request);

        $products = Product::query()
            ->orderable()
            ->with('crateType:id,name,deposit_cents')
            ->whereIn('id', array_keys($cart))
            ->get();

        $items = [];
        $subtotalCents = 0;
        $depositTotalCents = 0;
        $totalCrates = 0;

        // Groepeer de waarborg per leeggoedtype.
        $depositsByType = [];

        foreach ($products as $product) {
            $quantity = $cart[$product->id];

            $crateQuantity = $product->stock_unit === 'package'
                ? (int) $product->packages_per_crate
                : (float) $product->kg_per_crate;

            // Bereken de verkoopprijs per bak in centen.
            $unitPriceCents = (int) round(
                (float) $product->price * 100
            );

            $cratePriceCents = (int) round(
                $unitPriceCents * $crateQuantity
            );

            $lineTotalCents = $cratePriceCents * $quantity;

            // De waarborg wordt bepaald door het leeggoedtype.
            $crateType = $product->crateType;

            $depositPerCrateCents = (int) $crateType->deposit_cents;

            $lineDepositCents = $depositPerCrateCents * $quantity;

            $subtotalCents += $lineTotalCents;
            $depositTotalCents += $lineDepositCents;
            $totalCrates += $quantity;

            // Bewaar een overzicht per leeggoedtype.
            if (! isset($depositsByType[$crateType->id])) {
                $depositsByType[$crateType->id] = [
                    'crate_type_id' => $crateType->id,
                    'name' => $crateType->name,
                    'quantity' => 0,
                    'deposit_per_crate' => $depositPerCrateCents / 100,
                    'total_cents' => 0,
                ];
            }

            $depositsByType[$crateType->id]['quantity'] += $quantity;
            $depositsByType[$crateType->id]['total_cents'] += $lineDepositCents;

            $items[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'image_url' => $product->image_url,
                'stock_unit' => $product->stock_unit,
                'unit' => $product->unit,
                'unit_quantity' => $product->unit_quantity,
                'packages_per_crate' => $product->packages_per_crate,
                'kg_per_crate' => $product->kg_per_crate,
                'quantity' => $quantity,

                // Productprijzen.
                'crate_price' => $cratePriceCents / 100,
                'line_total' => $lineTotalCents / 100,

                // Leeggoedgegevens.
                'crate_type_id' => $crateType->id,
                'crate_type_name' => $crateType->name,
                'deposit_per_crate' => $depositPerCrateCents / 100,
                'line_deposit' => $lineDepositCents / 100,
            ];
        }

        // Zet de gegroepeerde waarborg om naar eurobedragen.
        $depositBreakdown = array_values(
            array_map(
                function (array $deposit): array {
                    return [
                        'crate_type_id' => $deposit['crate_type_id'],
                        'name' => $deposit['name'],
                        'quantity' => $deposit['quantity'],
                        'deposit_per_crate' => $deposit['deposit_per_crate'],
                        'total' => $deposit['total_cents'] / 100,
                    ];
                },
                $depositsByType
            )
        );

        usort(
            $depositBreakdown,
            fn(array $a, array $b): int =>
            strcmp($a['name'], $b['name'])
        );

        return Inertia::render('customer/cart/index', [
            'items' => $items,

            // Producten, exclusief leeggoedwaarborg.
            'subtotal' => $subtotalCents / 100,

            // Totale terugbetaalbare leeggoedwaarborg.
            'deposit_total' => $depositTotalCents / 100,

            // Waarborg uitgesplitst per leeggoedtype.
            'deposit_breakdown' => $depositBreakdown,

            // Producten + leeggoedwaarborg.
            'grand_total' => (
                $subtotalCents + $depositTotalCents
            ) / 100,

            'total_crates' => $totalCrates,
        ]);
    }

    /**
     * Voeg een aantal bakken toe aan het winkelmandje.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $product = Product::findOrFail($validated['product_id']);

        if (! $product->isOrderable()) {
            return back()->withErrors([
                'product_id' => 'Dit product is momenteel niet bestelbaar.',
            ]);
        }

        $cart = $this->getCart($request);

        $productId = $product->id;

        $currentQuantity = $cart[$productId] ?? 0;

        $newQuantity = $currentQuantity + $validated['quantity'];

        if ($newQuantity > self::MAX_CRATES_PER_PRODUCT) {
            return back()->withErrors([
                'quantity' => 'Je kunt maximaal 999 bakken per product bestellen.',
            ]);
        }

        $cart[$productId] = $newQuantity;

        $request->session()->put(self::SESSION_KEY, $cart);

        return back()->with(
            'success',
            'Product toegevoegd aan het winkelmandje.'
        );
    }

    /**
     * Wijzig het aantal bakken van een product.
     */
    public function update(
        Request $request,
        Product $product
    ): RedirectResponse {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $cart = $this->getCart($request);

        if (! isset($cart[$product->id])) {
            return back()->withErrors([
                'quantity' => 'Dit product staat niet in je winkelmandje.',
            ]);
        }

        if (! $product->isOrderable()) {
            return back()->withErrors([
                'quantity' => 'Dit product is momenteel niet bestelbaar.',
            ]);
        }

        $cart[$product->id] = $validated['quantity'];

        $request->session()->put(self::SESSION_KEY, $cart);

        return back()->with('success', 'Winkelmandje bijgewerkt.');
    }

    /**
     * Verwijder een product uit het winkelmandje.
     */
    public function destroy(
        Request $request,
        Product $product
    ): RedirectResponse {
        $cart = $this->getCart($request);

        unset($cart[$product->id]);

        $request->session()->put(self::SESSION_KEY, $cart);

        return back()->with(
            'success',
            'Product verwijderd uit het winkelmandje.'
        );
    }

    /**
     * Lees en normaliseer de winkelmandgegevens uit de sessie.
     *
     * Alleen product-ID's en positieve gehele aantallen worden bewaard.
     */
    private function getCart(Request $request): array
    {
        $stored = $request->session()->get(self::SESSION_KEY, []);

        if (! is_array($stored)) {
            return [];
        }

        $cart = [];

        foreach ($stored as $productId => $quantity) {
            if (
                ! ctype_digit((string) $productId) ||
                (int) $productId < 1 ||
                filter_var($quantity, FILTER_VALIDATE_INT) === false ||
                (int) $quantity < 1 ||
                (int) $quantity > self::MAX_CRATES_PER_PRODUCT
            ) {
                continue;
            }

            $cart[(int) $productId] = (int) $quantity;
        }

        return $cart;
    }
}
