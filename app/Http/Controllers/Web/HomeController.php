<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with(['category', 'inventory'])
            ->where('is_active', true)
            ->orderByDesc('created_at');

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $request->string('category')));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        return view('store.home', [
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'featuredProducts' => Product::with(['category', 'inventory'])->where('is_active', true)->latest()->take(4)->get(),
            'products' => $query->paginate(12)->withQueryString(),
        ]);
    }
}
