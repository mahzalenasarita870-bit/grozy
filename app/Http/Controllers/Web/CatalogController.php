<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::withCount('products')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $stores = Store::where('is_active', true)->orderBy('name')->get();

        $query = Product::with(['store', 'categoryRef'])->where('is_active', true);

        if ($request->filled('q')) {
            $search = $request->string('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        $activeCategory = null;
        if ($request->filled('kategori')) {
            $slug = $request->string('kategori');
            $activeCategory = Category::where('slug', $slug)->first();
            if ($activeCategory) {
                $query->where('category_id', $activeCategory->id);
            }
        }

        if ($request->filled('toko')) {
            $store = Store::where('slug', $request->string('toko'))->first();
            if ($store) {
                $query->where('store_id', $store->id);
            }
        }

        $sort = $request->string('sort', 'popular')->toString();
        match ($sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('sold_count'),
        };

        $products = $query->paginate(12)->withQueryString();

        return view('web.pages.catalog', compact(
            'products',
            'categories',
            'stores',
            'activeCategory',
            'sort'
        ));
    }

    public function show(Product $product): View
    {
        $product->load(['store', 'categoryRef']);

        $relatedProducts = Product::with(['store', 'categoryRef'])
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->where(function ($q) use ($product) {
                $q->where('category_id', $product->category_id)
                    ->orWhere('store_id', $product->store_id);
            })
            ->limit(4)
            ->get();

        return view('web.pages.product-detail', compact('product', 'relatedProducts'));
    }

    public function stores(): View
    {
        $stores = Store::withCount('products')
            ->where('is_active', true)
            ->orderByDesc('rating')
            ->get();

        return view('web.pages.stores', compact('stores'));
    }

    public function showStore(string $slug): View
    {
        $store = Store::where('slug', $slug)->firstOrFail();
        $products = Product::with(['store', 'categoryRef'])
            ->where('store_id', $store->id)
            ->where('is_active', true)
            ->orderByDesc('sold_count')
            ->get();

        return view('web.pages.store-detail', compact('store', 'products'));
    }
}
