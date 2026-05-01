<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2">
            <p class="text-xs uppercase tracking-[0.3em] text-slate-500">E-commerce OMS</p>
            <h2 class="text-2xl font-semibold text-slate-900">
                Browse categories, discover products, and place orders
            </h2>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-10 px-4 sm:px-6 lg:px-8">

            <!-- HERO + PRODUCTS -->
            <section class="grid gap-6 lg:grid-cols-[1.2fr,0.8fr] items-stretch">

                <!-- LEFT HERO -->
                <div class="h-full overflow-hidden rounded-[2rem] bg-slate-900 p-8 text-white">
                    <p class="text-sm uppercase tracking-[0.3em] text-slate-300">Shop smarter</p>

                    <h1 class="mt-4 text-4xl font-semibold leading-tight">
                        Multi-role commerce and fulfillment in one workspace.
                    </h1>

                    <p class="mt-4 max-w-2xl text-slate-300">
                        Customers can browse and buy, while warehouse, shipping, delivery, and admin teams each get
                        their own focused workflow.
                    </p>

                    <form action="{{ route('products.search') }}" method="GET"
                        class="mt-6 flex flex-col gap-3 sm:flex-row">

                        <input type="text" name="search"
                            placeholder="Search products, SKU, or description"
                            class="w-full rounded-full border-0 px-5 py-3 text-slate-900">

                        <button class="rounded-full bg-amber-400 px-6 py-3 font-semibold text-slate-900">
                            Search
                        </button>
                    </form>
                </div>

                <!-- RIGHT PRODUCTS SLIDER -->
                <div
                    x-data="{ index: 0 }"
                    x-init="setInterval(() => index = (index + 1) % {{ count($products) }}, 2500)"
                    class="relative h-full overflow-hidden rounded-[2rem]"
                >
                    @foreach ($products as $i => $product)
                        @php
                            $imagePath = $product->image_url
                                ? asset('images/' . $product->image_url)
                                : 'https://placehold.co/800x500/e2e8f0/0f172a?text=Product';
                        @endphp

                        <a href="{{ route('products.show', $product->id) }}"
                           x-show="index === {{ $i }}"
                           x-transition
                           class="absolute inset-0 block">

                            <img src="{{ $imagePath }}"
                                 alt="{{ $product->name }}"
                                 class="h-full w-full object-cover object-center">
                        </a>                                                                                                                                                                                                                                                                        
                    @endforeach
                </div>

            </section>

            <!-- CATEGORIES -->
            <section>
                <div class="mb-6 flex items-center justify-between">
                    <h3 class="text-2xl font-semibold text-slate-900">Categories</h3>
                    <a href="{{ route('products.index') }}"
                       class="text-sm font-semibold text-slate-700">
                        View all products
                    </a>
                </div>

                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                    @foreach ($categories as $category)
                        @php
                            $imagePath = $category->image_url
                                ? asset('images/' . $category->image_url)
                                : 'https://placehold.co/320x320/e2e8f0/0f172a?text=Category';
                        @endphp

                        <a href="{{ route('products.category', $category->slug) }}"
                           class="flex flex-col items-center hover:scale-105 transition">

                            <img src="{{ $imagePath }}"
                                 alt="{{ $category->name }}"
                                 class="h-40 w-40 rounded-full object-cover border-2 border-slate-300">

                            <p class="mt-2 text-sm font-medium text-slate-700">
                                {{ $category->name }}
                            </p>
                        </a>
                    @endforeach
                </div>
            </section>

            <!-- PRODUCTS GRID -->
            <section>
                <div class="mb-6 flex items-center justify-between">
                    <h3 class="text-2xl font-semibold text-slate-900">Products</h3>
                    <span class="text-sm text-slate-500">{{ $products->total() }} items</span>
                </div>

                @include('store.partials.product-grid', ['products' => $products])
            </section>

        </div>
    </div>
</x-app-layout>