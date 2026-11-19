<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CrateType;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category');

        // Gewoon productoverzicht met filters en paginering.
        $products = Product::query()
            ->with(['category:id,name', 'crateType:id,name,deposit_cents'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when(
                filter_var($categoryId, FILTER_VALIDATE_INT) !== false
                    && (int) $categoryId > 0,
                fn($query) => $query->where(
                    'product_category_id',
                    (int) $categoryId
                )
            )
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $categories = ProductCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        // Alle producten voor de sorteermodus, zonder paginering.
        $sortableProducts = Product::query()
            ->with('category:id,name')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id')
            ->get([
                'id',
                'product_category_id',
                'name',
                'sku',
                'image_path',
                'sort_order',
                'is_active',
            ])
            ->map(fn(Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'image_url' => $product->image_url,
                'category' => $product->category?->name,
                'is_active' => $product->is_active,
            ]);

        return Inertia::render('admin/products/index', [
            'products' => $products,
            'categories' => $categories,
            'sortableProducts' => $sortableProducts,
            'filters' => [
                'search' => $search,
                'category' => $categoryId,
            ],
        ]);
    }

    /**
     * Sla de volledige productvolgorde op.
     */
    public function updateOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_ids' => [
                'required',
                'array',
            ],
            'product_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id'),
            ],
        ]);

        DB::transaction(function () use ($validated) {
            $submittedIds = array_map(
                'intval',
                $validated['product_ids']
            );

            $existingIds = Product::query()
                ->lockForUpdate()
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->all();

            sort($submittedIds);
            sort($existingIds);

            if ($submittedIds !== $existingIds) {
                throw ValidationException::withMessages([
                    'product_ids' => 'De productlijst is gewijzigd. Vernieuw de pagina en probeer opnieuw.',
                ]);
            }

            foreach ($validated['product_ids'] as $index => $productId) {
                Product::query()
                    ->whereKey($productId)
                    ->update([
                        'sort_order' => $index,
                    ]);
            }
        });

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'De productvolgorde is succesvol opgeslagen.');
    }

    public function create(): Response
    {
        return Inertia::render('admin/products/create', [
            'categories' => ProductCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name']),

            'crateTypes' => CrateType::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'deposit_cents']),
        ]);
    }

    /**
     * Geeft de basis-SKU en de eerstvolgende beschikbare SKU terug.
     * Dit endpoint moet via een admin-route bereikbaar worden gemaakt.
     */
    public function previewSku(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_category_id' => [
                'required',
                'integer',
                Rule::exists('product_categories', 'id')->where('is_active', true),
            ],
            'name' => ['required', 'string', 'max:255'],
            'stock_unit' => ['required', Rule::in(['package', 'kg'])],
            'unit_quantity' => ['nullable', 'numeric', 'min:0', 'decimal:0,3', 'max:9999999.999'],
        ]);

        $baseSku = $this->generateBaseSku($validated, true);

        if ($baseSku === null) {
            return response()->json([
                'sku' => null,
                'exists' => false,
                'suggested_sku' => null,
            ]);
        }

        $suggestedSku = $this->findAvailableSku($baseSku);

        return response()->json([
            'sku' => $baseSku,
            'exists' => $suggestedSku !== $baseSku,
            'suggested_sku' => $suggestedSku,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->normalizePackaging(
            $request->validate($this->productRules())
        );

        $validated['slug'] = $this->generateUniqueSlug(
            $validated['name']
        );

        // SKU wordt uitsluitend bij het aanmaken automatisch gegenereerd.
        $validated['sku'] = $this->generateUniqueSku($validated);

        // De volgorde wordt uitsluitend via productbeheer ingesteld.
        unset($validated['sort_order']);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request
                ->file('image')
                ->store('products', 'public');
        }

        unset($validated['image']);

        try {
            DB::transaction(function () use ($validated) {
                $lastOrder = Product::query()
                    ->lockForUpdate()
                    ->max('sort_order');

                Product::create(array_merge($validated, [
                    'sort_order' => $lastOrder === null
                        ? 0
                        : (int) $lastOrder + 1,
                ]));
            });
        } catch (\Throwable $exception) {
            if (isset($validated['image_path'])) {
                Storage::disk('public')->delete(
                    $validated['image_path']
                );
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Het product is succesvol aangemaakt.');
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('admin/products/edit', [
            'product' => $product,

            'image_url' => $product->image_path
                ? asset('storage/' . $product->image_path)
                : null,

            'categories' => ProductCategory::query()
                ->where(function ($query) use ($product) {
                    $query->where('is_active', true)
                        ->orWhereKey($product->product_category_id);
                })
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name']),

            'crateTypes' => CrateType::query()
                ->where(function ($query) use ($product) {
                    $query->where('is_active', true);

                    if ($product->crate_type_id !== null) {
                        $query->orWhereKey($product->crate_type_id);
                    }
                })
                ->orderBy('name')
                ->get(['id', 'name', 'deposit_cents', 'is_active']),
        ]);
    }

    public function update(
        Request $request,
        Product $product
    ): RedirectResponse {
        $validated = $this->normalizePackaging(
            $request->validate($this->productRules($product->id)),
            $product
        );

        // De productvolgorde en bestaande SKU blijven behouden bij bewerken.
        unset($validated['sort_order'], $validated['sku']);

        if ($product->name !== $validated['name']) {
            $validated['slug'] = $this->generateUniqueSlug(
                $validated['name'],
                $product->id
            );
        }

        $oldImagePath = $product->image_path;
        $newImagePath = null;

        if ($request->hasFile('image')) {
            $newImagePath = $request
                ->file('image')
                ->store('products', 'public');

            $validated['image_path'] = $newImagePath;
        } elseif ($request->boolean('remove_image')) {
            $validated['image_path'] = null;
        }

        unset(
            $validated['image'],
            $validated['remove_image']
        );

        try {
            $product->update($validated);
        } catch (\Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if (
            $oldImagePath !== null
            && $oldImagePath !== $product->image_path
        ) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Het product is succesvol bijgewerkt.');
    }

    private function productRules(?int $productId = null): array
    {
        return [
            'product_category_id' => [
                'required',
                'integer',
                Rule::exists('product_categories', 'id')
                    ->where(function ($query) use ($productId) {
                        $query->where('is_active', true);

                        if ($productId !== null) {
                            $currentCategoryId = Product::query()
                                ->whereKey($productId)
                                ->value('product_category_id');

                            $query->orWhere('id', $currentCategoryId);
                        }
                    }),
            ],

            'crate_type_id' => [
                'required',
                'integer',
                Rule::exists('crate_types', 'id')
                    ->where(function ($query) use ($productId) {
                        $query->where('is_active', true);

                        if ($productId !== null) {
                            $currentCrateTypeId = Product::query()
                                ->whereKey($productId)
                                ->value('crate_type_id');

                            $query->orWhere('id', $currentCrateTypeId);
                        }
                    }),
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->ignore($productId),
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'unit' => [
                'required',
                'string',
                'max:50',
            ],

            'stock_unit' => [
                'required',
                Rule::in(['package', 'kg']),
            ],

            'unit_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
                'max:9999999.999',
            ],

            'packages_per_crate' => [
                'nullable',
                'required_if:stock_unit,package',
                'integer',
                'min:1',
                'max:1000',
            ],

            'kg_per_crate' => [
                'nullable',
                'required_if:stock_unit,kg',
                'numeric',
                'gt:0',
                'decimal:0,3',
                'max:9999999.999',
            ],

            'price' => [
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

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'remove_image' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * Normaliseert de verpakkingsgegevens van een product.
     */
    private function normalizePackaging(
        array $validated,
        ?Product $product = null
    ): array {
        if ($validated['stock_unit'] === 'package') {
            $validated['kg_per_crate'] = null;
        }

        if ($validated['stock_unit'] === 'kg') {
            $validated['packages_per_crate'] = null;
        }

        return $validated;
    }

    private function generateUniqueSlug(
        string $name,
        ?int $ignoreProductId = null
    ): string {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'product';
        }

        $slug = $baseSlug;
        $counter = 2;

        while (
            Product::query()
            ->where('slug', $slug)
            ->when(
                $ignoreProductId !== null,
                fn($query) => $query->whereKeyNot($ignoreProductId)
            )
            ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Genereer een unieke SKU voor een nieuw product.
     */
    private function generateUniqueSku(array $data): string
    {
        $baseSku = $this->generateBaseSku($data);

        return $this->findAvailableSku($baseSku);
    }

    /**
     * Dezelfde SKU-regels worden gebruikt bij opslaan en bij de preview.
     * 0.0 is alleen toegestaan als tijdelijke preview zonder ingevuld gewicht.
     */
    private function generateBaseSku(array $data, bool $allowPlaceholder = false): ?string
    {
        $category = ProductCategory::query()
            ->findOrFail($data['product_category_id']);

        $categoryCode = substr(
            preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii($category->name))),
            0,
            4
        );
        $categoryCode = $categoryCode !== '' ? $categoryCode : 'CAT';

        $name = Str::lower(Str::ascii(trim($data['name'])));
        $name = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:kg|g|l|ml)\b/i', ' ', $name);
        $name = preg_replace('/\b(vastkokend|aardappelen|aardappel|bulk)\b/i', ' ', $name);

        $words = preg_split('/[^a-z0-9]+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        $variant = $words !== [] ? end($words) : 'product';
        $productCode = substr(Str::upper($variant), 0, 4);

        // De productsoort is leidend, niet het woord "Bulk" in de naam.
        if ($data['stock_unit'] === 'kg') {
            $unitCode = 'BU';
        } else {
            $quantity = (float) ($data['unit_quantity'] ?? 0);

            if ($quantity <= 0 && !$allowPlaceholder) {
                throw ValidationException::withMessages([
                    'unit_quantity' => 'Vul een geldige hoeveelheid per eenheid in.',
                ]);
            }

            $unitCode = rtrim(rtrim(number_format($quantity, 3, '.', ''), '0'), '.');

            if (!str_contains($unitCode, '.')) {
                $unitCode .= '.0';
            }
        }

        return "{$categoryCode}-{$productCode}-{$unitCode}";
    }

    /**
     * Bestaande productcodes blijven onaangeroerd.
     */
    private function findAvailableSku(string $baseSku): string
    {
        $sku = $baseSku;
        $counter = 2;

        while (Product::query()->where('sku', $sku)->exists()) {
            $sku = "{$baseSku}-{$counter}";
            $counter++;
        }

        return $sku;
    }
}
