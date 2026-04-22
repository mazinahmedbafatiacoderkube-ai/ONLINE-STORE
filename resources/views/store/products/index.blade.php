<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Store</p>
                <h2 class="text-2xl font-semibold text-slate-900">{{ $selectedCategory->name ?? 'All Products' }}</h2>
            </div>
            <form action="{{ route('products.search') }}" method="GET" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search" class="rounded-full border-slate-300">
                <button class="rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Go</button>
            </form>
        </div>
    </x-slot>
    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('products.index') }}" class="rounded-full border px-4 py-2 text-sm {{ request()->routeIs('products.index') && !isset($selectedCategory) ? 'bg-slate-900 text-white' : 'bg-white text-slate-700' }}">All</a>
                @foreach ($categories as $category)
                    <a href="{{ route('products.category', $category->slug) }}" class="rounded-full border px-4 py-2 text-sm {{ (isset($selectedCategory) && $selectedCategory->id === $category->id) ? 'bg-slate-900 text-white' : 'bg-white text-slate-700' }}">{{ $category->name }}</a>
                @endforeach
            </div>
            @include('store.partials.product-grid', ['products' => $products])
        </div>
    </div>
</x-app-layout>
