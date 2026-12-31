<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StoreProductController extends Controller
{
    public function stores(): JsonResponse
    {
        $stores = Store::withCount('products')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $stores,
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $query = Product::with(['store', 'categoryRef'])->where('is_active', true);

        if ($request->filled('store_id')) {
            $query->where('store_id', $request->integer('store_id'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('category') && $request->string('category') !== 'Semua') {
            $query->where('category', 'like', '%' . $request->string('category') . '%');
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->get(),
        ]);
    }

    public function showProduct(Product $product): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $product->load(['store', 'categoryRef']),
        ]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $data = $request->validate([
            'store_id' => 'required|exists:stores,id',
            'category_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:150',
            'sku' => 'nullable|string|max:50|unique:products,sku',
            'category' => 'required|string|max:100',
            'unit' => 'nullable|string|max:40',
            'price' => 'required|integer|min:0',
            'weight_gram' => 'nullable|integer|min:50',
            'stock' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image_url' => 'nullable|string|max:500',
        ]);

        $data['sku'] = $data['sku'] ?? ('PRD-' . strtoupper(Str::random(5)));
        $data['unit'] = $data['unit'] ?? 'pcs';
        $data['weight_gram'] = $data['weight_gram'] ?? 500;

        $product = Product::create($data)->load('store');

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan.',
            'data' => $product,
        ], 201);
    }

    public function updateProduct(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:150',
            'category' => 'sometimes|string|max:100',
            'unit' => 'sometimes|string|max:40',
            'price' => 'sometimes|integer|min:0',
            'weight_gram' => 'sometimes|integer|min:50',
            'stock' => 'sometimes|integer|min:0',
            'description' => 'nullable|string',
            'image_url' => 'nullable|string|max:500',
            'is_active' => 'sometimes|boolean',
        ]);

        $product->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui.',
            'data' => $product->fresh('store'),
        ]);
    }

    public function destroyProduct(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus.',
        ]);
    }
}
