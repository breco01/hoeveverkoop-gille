<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CrateType;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category');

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
            ->paginate(15)
            ->withQueryString();

        $categories = ProductCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        return Inertia::render('admin/products/index', [
            'products' => $products,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category' => $categoryId,
            ],
        ]);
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

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->normalizePackaging(
            $request->validate($this->productRules())
        );

        // Genereer een unieke URL-vriendelijke productnaam.
        $validated['slug'] = $this->generateUniqueSlug(
            $validated['name']
        );

        // Bewaar de afbeelding indien er een werd geüpload.
        if ($request->hasFile('image')) {
            $validated['image_path'] = $request
                ->file('image')
                ->store('products', 'public');
        }

        unset($validated['image']);

        try {
            Product::create($validated);
        } catch (\Throwable $exception) {
            // Verwijder de afbeelding als het product niet kon worden opgeslagen.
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

        if ($product->name !== $validated['name']) {
            $validated['slug'] = $this->generateUniqueSlug(
                $validated['name'],
                $product->id
            );
        }

        $oldImagePath = $product->image_path;
        $newImagePath = null;

        // Een nieuwe afbeelding vervangt de bestaande afbeelding.
        if ($request->hasFile('image')) {
            $newImagePath = $request
                ->file('image')
                ->store('products', 'public');

            $validated['image_path'] = $newImagePath;
        } elseif ($request->boolean('remove_image')) {
            // De bestaande afbeelding verwijderen zonder een nieuwe te uploaden.
            $validated['image_path'] = null;
        }

        unset(
            $validated['image'],
            $validated['remove_image']
        );

        try {
            $product->update($validated);
        } catch (\Throwable $exception) {
            // Ruim een nieuwe upload op als de database-update mislukt.
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        // Verwijder het oude bestand pas nadat de update is geslaagd.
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
                    ->where('is_active', true),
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

            'sort_order' => [
                'required',
                'integer',
                'min:0',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],

            // Productafbeelding.
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            // Enkel beschikbaar bij het bewerken van een product.
            'remove_image' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * Normaliseert de verpakkingsgegevens van een product.
     *
     * Geert bepaalt zelf hoeveel zakken of kilogram
     * er in één bak zitten.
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
}
