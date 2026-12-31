<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('products')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $featuredProducts = Product::with(['store', 'categoryRef'])
            ->where('is_active', true)
            ->orderByDesc('sold_count')
            ->limit(8)
            ->get();

        $newestProducts = Product::with(['store', 'categoryRef'])
            ->where('is_active', true)
            ->latest()
            ->limit(4)
            ->get();

        $stores = Store::withCount('products')
            ->where('is_active', true)
            ->orderByDesc('rating')
            ->limit(4)
            ->get();

        $stats = [
            'products' => Product::where('is_active', true)->count(),
            'stores' => Store::where('is_active', true)->count(),
            'categories' => Category::where('is_active', true)->count(),
            'orders' => Order::count(),
            'db_driver' => strtoupper(DB::connection()->getDriverName()),
        ];

        return view('web.pages.home', compact(
            'categories',
            'featuredProducts',
            'newestProducts',
            'stores',
            'stats'
        ));
    }
}
