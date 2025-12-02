<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function show($id)
    {
        // Define a unique key for this product's cache
        $cacheKey = 'product_stock_' . $id;

        $productData = Cache::remember($cacheKey, 60, function () use ($id) {
            $product = Product::findOrFail($id);

            return [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->price,
                'available_stock' => $product->stock,
            ];
        });

        return response()->json($productData);
    }
}
