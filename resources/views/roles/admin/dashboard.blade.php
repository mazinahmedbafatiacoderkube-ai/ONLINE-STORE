<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Administration</p>
            <h2 class="text-2xl font-semibold text-slate-900">Admin Dashboard</h2>
            <p class="mt-1 text-sm text-slate-500">Central oversight for staff, catalog, reporting, and operational review.</p>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">Staff Members</p>
                    <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $staffCount }}</div>
                </div>
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">Orders</p>
                    <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $orderCount }}</div>
                </div>
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">Products</p>
                    <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $productCount }}</div>
                </div>
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">Categories</p>
                    <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $categoryCount }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
