<x-app-layout>
    @php
        $imagePath = $product->image_url
            ? asset('images/' . $product->image_url)
            : 'https://placehold.co/1200x900/e2e8f0/0f172a?text=Product';
    @endphp
    <x-slot name="header">
        <div>
            <p class="text-xs uppercase tracking-[0.3em] text-slate-500">
                {{ $product->category?->name ?? 'Product' }}
            </p>
            <h2 class="text-2xl font-semibold text-slate-900">
                {{ $product->name }}
            </h2>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-10 px-4 sm:px-6 lg:px-8">

            <section class="grid gap-8 lg:grid-cols-2">
                <!-- PRODUCT IMAGE -->
                <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-sm">
                    <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-sm">
                        <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-sm">
                            <img src="{{ $imagePath }}" alt="{{ $product->name }}"
                                class="h-[520px] w-full object-cover">
                        </div>
                    </div>
                </div>

                <!-- PRODUCT DETAILS -->
                <div class="rounded-[2rem] border border-slate-200 bg-white p-8 shadow-sm">
                    @if ($errors->has('quantity'))
                        <div class="mb-6 rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700">
                            {{ $errors->first('quantity') }}
                        </div>
                    @endif

                    <div class="flex items-center justify-between">
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                            {{ $product->sku }}
                        </span>

                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                            {{ $product->stock ?? $product->inventory?->available_stock ?? 0 }} available
                        </span>
                    </div>

                    <p class="mt-6 text-3xl font-semibold text-slate-900">
                        Rs. {{ number_format($product->price, 2) }}
                    </p>

                    <p class="mt-4 text-slate-600">
                        {{ $product->description }}
                    </p>

                    @auth
                        @if (auth()->user()->role === 'user')
                            @php($availableStock = $product->stock ?? $product->inventory?->available_stock ?? 0)

                            <form method="POST" action="{{ route('cart.add', ['productId' => $product->id]) }}" class="mt-6 space-y-4">
                                @csrf

                                <div>
                                    <label class="text-sm font-medium text-slate-700">Quantity</label>
                                    <input type="number" min="1" max="{{ max($availableStock, 1) }}" name="quantity" value="{{ old('quantity', 1) }}"
                                        @disabled($availableStock < 1)
                                        class="mt-2 block w-32 rounded-xl border-slate-300">
                                </div>

                                <button class="rounded-full bg-slate-900 px-6 py-3 font-semibold text-white disabled:cursor-not-allowed disabled:bg-slate-300"
                                    @disabled($availableStock < 1)>
                                    Add to cart
                                </button>
                            </form>

                            @if ($availableStock < 1)
                                <p class="mt-3 text-sm text-rose-600">
                                    This product is currently out of stock and cannot be added to the cart.
                                </p>
                            @endif
                        @else
                            <div class="mt-6 rounded-2xl bg-slate-100 px-4 py-3 text-sm text-slate-700">
                                Ordering is available only for customer accounts. Staff can review product information here.
                            </div>
                        @endif
                    @else
                        <div class="mt-6 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-700">
                            Sign in to add items to your cart and place orders.
                        </div>
                    @endauth

                </div>

            </section>

            <!-- RELATED PRODUCTS -->
            <section>
                <h3 class="mb-6 text-xl font-semibold text-slate-900">
                    You may also like
                </h3>

                @include('store.partials.product-grid', ['products' => $relatedProducts])
            </section>

        </div>
    </div>
</x-app-layout>
