<div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
    @forelse ($products as $product)
        @php
            $imagePath = $product->image_url
                ? asset('images/' . $product->image_url)
                : 'https://placehold.co/800x500/e2e8f0/0f172a?text=Product';
        @endphp
        <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-sm">
            <img src="{{ $imagePath }}" alt="{{ $product->name }}" class="h-56 w-full object-cover">
            <div class="p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm text-slate-500">{{ $product->category?->name ?? 'Uncategorized' }}</p>
                        <h4 class="mt-1 text-xl font-semibold text-slate-900">{{ $product->name }}</h4>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                        {{ $product->inventory?->available_stock ?? 0 }} in stock
                    </span>
                </div>
                <p class="mt-3 text-sm text-slate-500">{{ $product->description }}</p>
                <div class="mt-5 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-lg font-semibold text-slate-900">Rs. {{ number_format($product->price, 2) }}</p>
                        <p class="mt-1 text-xs font-semibold {{ ($product->stock ?? $product->inventory?->available_stock ?? 0) > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ ($product->stock ?? $product->inventory?->available_stock ?? 0) > 0 ? 'In Stock' : 'Out of Stock' }}
                        </p>
                    </div>
                    <a href="{{ route('products.show', $product->id) }}" class="rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white">
                        View product
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-span-full rounded-[2rem] border border-dashed border-slate-300 bg-white px-6 py-16 text-center text-slate-500">
            No products found for this filter.
        </div>
    @endforelse
</div>

@if (method_exists($products, 'links'))
    <div class="mt-8">
        {{ $products->links() }}
    </div>
@endif
