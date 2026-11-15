<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class ProductCatalogController extends Controller
{
    /**
     * Display the product catalog for business customers.
     *
     * Only active products with valid pricing and
     * configured crate quantities are included.
     */
    public function index(): Response
    {
        $products = Product::query()
            ->orderable()
            ->whereHas('category', function ($query) {
                $query->where('is_active', true);
            })
            ->with('category:id,name')
            ->orderBy('product_category_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get([
                'id',
                'product_category_id',
                'name',
                'slug',
                'sku',
                'description',
                'unit',
                'unit_quantity',
                'stock_unit',
                'price',
                'packages_per_crate',
                'kg_per_crate',
                'image_path',
            ]);

        return Inertia::render('customer/products/index', [
            'products' => $products,
        ]);
    }
}
