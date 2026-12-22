<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ProductResource::collection(Product::orderBy('name')->get());
    }

    public function lowStock(Request $request): AnonymousResourceCollection
    {
        $request->validate(['threshold' => ['sometimes', 'integer', 'min:0', 'max:1000000']]);

        $threshold = $request->integer('threshold', config('store.low_stock_threshold'));

        return ProductResource::collection(
            Product::lowStock($threshold)->orderBy('stock')->orderBy('name')->get()
        )->additional(['meta' => ['threshold' => $threshold]]);
    }
}
