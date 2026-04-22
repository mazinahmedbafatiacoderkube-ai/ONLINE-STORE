<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold text-slate-900">
            {{ $product ? 'Edit Product' : 'Create Product' }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="mb-6 rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
            @endif

            <form
                method="POST"
                enctype="multipart/form-data"
                action="{{ $product ? route('warehouse.products.update', $product->id) : route('warehouse.products.store') }}"
                class="rounded-3xl bg-white p-6 shadow-sm"
            >
                @csrf

                @if ($product)
                    @method('PUT')
                @endif

                <div class="grid gap-5">

                    {{-- PRODUCT NAME --}}
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Product Name</label>
                        <input
                            type="text"
                            name="name"
                            value="{{ old('name', $product->name ?? '') }}"
                            class="w-full rounded-2xl border-slate-300"
                            required
                        >
                    </div>

                    {{-- SKU --}}
                    @if (! $product)
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">SKU</label>
                            <input
                                type="text"
                                name="sku"
                                value="{{ old('sku') }}"
                                class="w-full rounded-2xl border-slate-300"
                                required
                            >
                        </div>
                    @endif

                    {{-- CATEGORY (ONLY EXISTING) --}}
                    <div>
                        <label class="mb-2 block text-sm font-medium">Category</label>
                        <select name="category_id" class="w-full rounded-2xl border-slate-300" required>
                            <option value="">Choose category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}"
                                    @selected(old('category_id', $product->category_id ?? '') == $category->id)
                                >
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- PRICE --}}
                    <div>
                        <label class="mb-2 block text-sm font-medium">Price</label>
                        <input
                            type="number"
                            step="0.01"
                            name="price"
                            value="{{ old('price', $product->price ?? '') }}"
                            class="w-full rounded-2xl border-slate-300"
                            required
                        >
                    </div>

                    @if (! $product)
                        <div>
                            <label class="mb-2 block text-sm font-medium">Opening Stock</label>
                            <input
                                type="number"
                                min="0"
                                name="stock"
                                value="{{ old('stock', 0) }}"
                                class="w-full rounded-2xl border-slate-300"
                                required
                            >
                        </div>
                    @else
                        <div class="rounded-2xl bg-slate-50 px-4 py-3">
                            <p class="text-sm text-slate-500">Current Stock</p>
                            <div class="mt-2 flex items-center gap-3">
                                <span class="text-lg font-semibold text-slate-900">{{ $product->stock }}</span>
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $product->stockStatusClass() }}">
                                    {{ $product->stockStatusLabel() }}
                                </span>
                            </div>
                            <a href="{{ route('warehouse.inventory') }}" class="mt-3 inline-block text-sm font-semibold text-slate-700">Adjust stock in inventory</a>
                        </div>
                    @endif

                    {{-- IMAGE --}}
                    <div>
                        <label class="mb-2 block text-sm font-medium">Product Image</label>
                        <input type="file" name="image" class="w-full rounded-2xl border-slate-300">
                    </div>

                    {{-- CURRENT IMAGE --}}
                    @if ($product && $product->image_url)
                        @php
                            $imagePath = $product->image_url
                                ? asset('images/' . $product->image_url)
                                : 'https://placehold.co/800x500/e2e8f0/0f172a?text=Product';
                        @endphp
                        <img src="{{ $imagePath }}" alt="{{ $product->name }}" class="h-32 w-32 rounded-xl border object-cover">
                    @endif

                    {{-- DESCRIPTION --}}
                    <div>
                        <label class="mb-2 block text-sm font-medium">Description</label>
                        <textarea name="description" rows="4" class="w-full rounded-2xl border-slate-300">{{ old('description', $product->description ?? '') }}</textarea>
                    </div>

                    {{-- ACTIVE --}}
                    @if ($product)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="is_active" value="1"
                                @checked(old('is_active', $product->is_active))
                            >
                            Active product
                        </label>
                    @endif

                    {{-- SUBMIT --}}
                    <button class="rounded-full bg-slate-900 px-5 py-3 text-white font-semibold">
                        {{ $product ? 'Update Product' : 'Create Product' }}
                    </button>

                </div>
            </form>

        </div>
    </div>
</x-app-layout>
