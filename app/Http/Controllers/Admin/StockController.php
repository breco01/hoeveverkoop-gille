<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use RuntimeException;

class StockController extends Controller
{
    public function __construct(
        private readonly StockService $stockService
    ) {}

    /**
     * Display the stock overview.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $products = Product::query()
            ->with(['category', 'stock'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $products->getCollection()->transform(function (Product $product) {
            $stock = $product->stock;

            $quantity = $stock?->quantity ?? '0.000';
            $reserved = $stock?->reserved_quantity ?? '0.000';
            $minimum = $stock?->minimum_quantity ?? '0.000';

            return [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'unit' => $product->unit,
                'category' => $product->category?->name,
                'is_active' => $product->is_active,
                'quantity' => $quantity,
                'reserved_quantity' => $reserved,
                'available_quantity' => number_format(
                    (float) $quantity - (float) $reserved,
                    3,
                    '.',
                    ''
                ),
                'minimum_quantity' => $minimum,
                'is_low_stock' => $stock?->is_low_stock ?? false,
                'is_out_of_stock' => $stock?->is_out_of_stock ?? true,
            ];
        });

        return Inertia::render('admin/stock/index', [
            'products' => $products,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Display the stock details and movement history.
     */
    public function show(Product $product): Response
    {
        $product->load(['category', 'stock']);

        $movements = StockMovement::query()
            ->where('product_id', $product->id)
            ->with('user:id,name')
            ->latest('id')
            ->paginate(20);

        return Inertia::render('admin/stock/show', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'unit' => $product->unit,
                'category' => $product->category?->name,
                'image_url' => $product->image_url,
                'is_active' => $product->is_active,
                'stock' => [
                    'quantity' => $product->stock?->quantity ?? '0.000',
                    'reserved_quantity' => $product->stock?->reserved_quantity ?? '0.000',
                    'minimum_quantity' => $product->stock?->minimum_quantity ?? '0.000',
                    'available_quantity' => number_format(
                        (float) ($product->stock?->quantity ?? 0)
                            - (float) ($product->stock?->reserved_quantity ?? 0),
                        3,
                        '.',
                        ''
                    ),
                ],
            ],
            'movements' => $movements,
        ]);
    }

    /**
     * Add, remove or correct physical stock.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'type' => [
                'required',
                Rule::in(['addition', 'removal', 'correction']),
            ],
            'quantity' => [
                'required',
                'integer',
                'min:0',
                'max:999999',
            ],
            'reason' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $type = $validated['type'];
        $quantity = $validated['quantity'];
        $reason = $validated['reason'] ?? null;

        if ($type !== 'correction' && (float) $quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'De hoeveelheid moet groter zijn dan nul.',
            ]);
        }

        try {
            match ($type) {
                'addition' => $this->stockService->addStock(
                    $product,
                    $quantity,
                    $request->user(),
                    $reason
                ),
                'removal' => $this->stockService->removeStock(
                    $product,
                    $quantity,
                    $request->user(),
                    $reason
                ),
                'correction' => $this->stockService->correctStock(
                    $product,
                    $quantity,
                    $request->user(),
                    $reason
                ),
            };
        } catch (InvalidArgumentException | RuntimeException $exception) {
            throw ValidationException::withMessages([
                'quantity' => $exception->getMessage(),
            ]);
        }

        return back()->with(
            'success',
            'De voorraad werd succesvol bijgewerkt.'
        );
    }

    /**
     * Update the minimum stock threshold.
     */
    public function updateMinimum(
        Request $request,
        Product $product
    ): RedirectResponse {
        $validated = $request->validate([
            'minimum_quantity' => [
                'required',
                'integer',
                'min:0',
                'max:999999',
            ],
        ]);

        DB::transaction(function () use ($product, $validated) {
            ProductStock::query()->updateOrCreate(
                ['product_id' => $product->id],
                ['minimum_quantity' => $validated['minimum_quantity']]
            );
        });

        return back()->with(
            'success',
            'De minimumvoorraad werd succesvol bijgewerkt.'
        );
    }
}
