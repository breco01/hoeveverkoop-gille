<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductCategoryController extends Controller
{
    /**
     * Display a listing of product categories.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $categories = ProductCategory::query()
            ->withCount('products')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/product-categories/index', [
            'categories' => $categories,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Show the form for creating a new product category.
     */
    public function create(): Response
    {
        return Inertia::render('admin/product-categories/create');
    }

    /**
     * Store a newly created product category.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            $this->categoryRules()
        );

        $validated['slug'] = $this->generateUniqueSlug(
            $validated['name']
        );

        ProductCategory::create($validated);

        return redirect()
            ->route('admin.product-categories.index')
            ->with('success', 'De productcategorie is succesvol aangemaakt.');
    }

    /**
     * Show the form for editing an existing product category.
     */
    public function edit(ProductCategory $productCategory): Response
    {
        return Inertia::render('admin/product-categories/edit', [
            'category' => $productCategory,
        ]);
    }

    /**
     * Update an existing product category.
     */
    public function update(
        Request $request,
        ProductCategory $productCategory
    ): RedirectResponse {
        $validated = $request->validate(
            $this->categoryRules($productCategory->id)
        );

        /*
         * Preserve the existing slug when the name has not changed.
         * This prevents unnecessary changes to category URLs.
         */
        if ($productCategory->name !== $validated['name']) {
            $validated['slug'] = $this->generateUniqueSlug(
                $validated['name'],
                $productCategory->id
            );
        }

        $productCategory->update($validated);

        return redirect()
            ->route('admin.product-categories.index')
            ->with('success', 'De productcategorie is succesvol bijgewerkt.');
    }

    /**
     * Validation rules for creating and updating categories.
     *
     * @return array<string, array<int, mixed>>
     */
    private function categoryRules(?int $categoryId = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
                'max:5000',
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
        ];
    }

    /**
     * Generate a unique URL-friendly slug for a category.
     */
    private function generateUniqueSlug(
        string $name,
        ?int $ignoreCategoryId = null
    ): string {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'categorie';
        }

        $slug = $baseSlug;
        $counter = 2;

        while (
            ProductCategory::query()
                ->where('slug', $slug)
                ->when(
                    $ignoreCategoryId !== null,
                    fn ($query) => $query->whereKeyNot($ignoreCategoryId)
                )
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}