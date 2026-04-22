<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-2xl font-semibold text-slate-900">Inventory</h2>
            <a href="{{ route('warehouse.inventory.low-stock') }}" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Low Stock</a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @foreach ($products as $product)
                <div id="product-{{ $product->id }}" class="rounded-3xl bg-white p-5 shadow-sm {{ $selectedProductId === $product->id ? 'ring-2 ring-slate-900 ring-offset-2' : '' }}">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-900">{{ $product->name }}</h3>
                            <p class="text-sm text-slate-500">{{ $product->category?->name ?? 'Uncategorized' }}</p>
                            @if ($selectedProductId === $product->id)
                                <p class="mt-2 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Selected product</p>
                            @endif
                            <div class="mt-3 flex items-center gap-3">
                                <span class="text-sm font-semibold text-slate-900">Current stock: {{ $product->stock }}</span>
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $product->stockStatusClass() }}">
                                    {{ $product->stockStatusLabel() }}
                                </span>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('warehouse.inventory.update', $product->id) }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            @csrf
                            @method('PUT')
                            <select name="stock_action" class="rounded-2xl border-slate-300">
                                <option value="set">Set stock to</option>
                                <option value="increase">Increase by</option>
                                <option value="decrease">Decrease by</option>
                            </select>
                            <input type="number" min="0" name="stock_amount" value="0" class="w-28 rounded-2xl border-slate-300">
                            <button class="rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Update Stock</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
