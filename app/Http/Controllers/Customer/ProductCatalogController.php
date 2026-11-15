<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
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
    public function index(Request $request): Response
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

        // Lees het winkelmandje uit de huidige sessie.
        $cart = $request->session()->get('customer_cart', []);

        $cartCrates = 0;

        if (is_array($cart)) {
            foreach ($cart as $productId => $quantity) {
                // Tel alleen geldige product-ID's en aantallen mee.
                if (
                    ! ctype_digit((string) $productId) ||
                    (int) $productId < 1 ||
                    filter_var($quantity, FILTER_VALIDATE_INT) === false ||
                    (int) $quantity < 1 ||
                    (int) $quantity > 999
                ) {
                    continue;
                }

                $cartCrates += (int) $quantity;
            }
        }

        return Inertia::render('customer/products/index', [
            'products' => $products,
            'cartCrates' => $cartCrates,
        ]);
    }
}
