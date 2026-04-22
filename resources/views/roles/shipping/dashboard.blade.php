<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold text-slate-900">Shipping Dashboard</h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto grid max-w-7xl gap-4 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">
            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500">Packed Orders</p>
                <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $packedCount }}</div>
            </div>
            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500">Shipments</p>
                <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $shipmentCount }}</div>
            </div>
            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500">Active Returns</p>
                <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $returnCount }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
