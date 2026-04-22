<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-2xl font-semibold text-slate-900">Products</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('warehouse.categories') }}" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Manage Categories</a>
                <a href="{{ route('warehouse.products.create') }}" class="rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white">New Product</a>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-3xl bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Product</th>
                            <th class="px-4 py-3 text-left">Category</th>
                            <th class="px-4 py-3 text-left">Price</th>
                            <th class="px-4 py-3 text-left">Stock</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr class="border-t">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900">{{ $product->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $product->sku }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $product->category?->name ?? 'Uncategorized' }}</td>
                                <td class="px-4 py-3">Rs. {{ number_format($product->price, 2) }}</td>
                                <td class="px-4 py-3">{{ $product->stock }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $product->stockStatusClass() }}">
                                        {{ $product->stockStatusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('warehouse.products.edit', $product->id) }}" class="mr-3 font-semibold text-slate-700">Edit</a>
                                    <form method="POST" action="{{ route('warehouse.products.delete', $product->id) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-rose-600">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
