<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::with(['category', 'inventory'])
            ->where('is_active', true)
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(function ($builder) use ($search) {
                    $builder->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->paginate(12)
            ->withQueryString();

        return view('store.products.index', [
            'products' => $products,
            'categories' => Category::where('is_active', true)->get(),
        ]);
    }

    public function show(int $id): View
    {
        return view('store.products.show', [
            'product' => Product::with(['category', 'inventory'])->findOrFail($id),
            'relatedProducts' => Product::with('inventory')->where('is_active', true)->whereKeyNot($id)->take(4)->get(),
        ]);
    }

    public function byCategory(string $category): View
    {
        $categoryModel = Category::where('slug', $category)->firstOrFail();

        return view('store.products.index', [
            'products' => Product::with(['category', 'inventory'])->where('category_id', $categoryModel->id)->where('is_active', true)->paginate(12),
            'categories' => Category::where('is_active', true)->get(),
            'selectedCategory' => $categoryModel,
        ]);
    }

    public function search(Request $request): View
    {
        return $this->index($request);
    }
}
