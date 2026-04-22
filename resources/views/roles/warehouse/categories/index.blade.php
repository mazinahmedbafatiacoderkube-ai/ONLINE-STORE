<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-2xl font-semibold text-slate-900">Categories</h2>
            <div class="flex gap-3">
                <a href="{{ route('warehouse.products') }}" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Products</a>
                <a href="{{ route('warehouse.orders.index') }}" class="rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Warehouse Orders</a>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[420px_minmax(0,1fr)] lg:px-8">
            <form method="POST"
                action="{{ $editingCategory ? route('warehouse.categories.update', $editingCategory->id) : route('warehouse.categories.store') }}"
                enctype="multipart/form-data"
                class="rounded-3xl bg-white p-6 shadow-sm">
                @csrf
                @if ($editingCategory)
                    @method('PUT')
                @endif

                <div class="space-y-4">
                    <h3 class="text-lg font-semibold text-slate-900">{{ $editingCategory ? 'Edit Category' : 'Add Category' }}</h3>

                    <input type="text" name="name" value="{{ old('name', $editingCategory->name ?? '') }}"
                        placeholder="Category name"
                        class="w-full rounded-2xl border-slate-300" required>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Category Image</label>
                        <input type="file" name="image" accept="image/*" class="w-full rounded-2xl border-slate-300">
                    </div>

                    @if ($editingCategory?->image_url)
                        @php
                            $imagePath = $editingCategory->image_url
                                ? asset('images/' . $editingCategory->image_url)
                                : 'https://placehold.co/320x320/e2e8f0/0f172a?text=Category';
                        @endphp
                        <img src="{{ $imagePath }}" alt="{{ $editingCategory->name }}" class="h-24 w-24 rounded-2xl object-cover">
                    @endif

                    <textarea name="description" rows="4"
                        placeholder="Description (optional)"
                        class="w-full rounded-2xl border-slate-300">{{ old('description', $editingCategory->description ?? '') }}</textarea>

                    <label class="flex items-center gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300"
                            @checked(old('is_active', $editingCategory?->is_active ?? true))>
                        Active category
                    </label>

                    <button type="submit"
                        class="rounded-full bg-slate-900 px-5 py-3 font-semibold text-white">
                        {{ $editingCategory ? 'Update Category' : 'Add Category' }}
                    </button>

                    @if ($editingCategory)
                        <a href="{{ route('warehouse.categories') }}" class="inline-block rounded-full border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700">
                            Cancel Edit
                        </a>
                    @endif
                </div>
            </form>

            <div class="overflow-hidden rounded-3xl bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Image</th>
                            <th class="px-4 py-3 text-left">Name</th>
                            <th class="px-4 py-3 text-left">Slug</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-left">Description</th>
                            <th class="px-4 py-3 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr class="border-t">
                                <td class="px-4 py-3">
                                    @if ($category->image_url)
                                        @php
                                            $imagePath = $category->image_url
                                                ? asset('images/' . $category->image_url)
                                                : 'https://placehold.co/320x320/e2e8f0/0f172a?text=Category';
                                        @endphp
                                        <img src="{{ $imagePath }}" alt="{{ $category->name }}" class="h-10 w-10 rounded-lg object-cover">
                                    @else
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gray-200 text-xs text-gray-500">
                                            No
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $category->name }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ $category->slug }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $category->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $category->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">{{ $category->description ?: 'No description' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-3">
                                        <a href="{{ route('warehouse.categories.edit', $category->id) }}" class="font-semibold text-slate-700">Edit</a>
                                        <form action="{{ route('warehouse.categories.delete', $category->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" onclick="return confirm('Are you sure you want to delete this category?')" class="font-semibold text-rose-600">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-slate-500">
                                    No categories found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
