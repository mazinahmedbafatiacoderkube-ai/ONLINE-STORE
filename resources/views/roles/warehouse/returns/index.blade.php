<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-2xl font-semibold text-slate-900">Return Requests</h2>
            <a href="{{ route('warehouse.orders.index') }}" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Warehouse Orders</a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @forelse ($returns as $return)
                <a href="{{ route('warehouse.returns.details', $return->id) }}" class="block rounded-3xl bg-white p-5 shadow-sm">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-3">
                                <h3 class="font-semibold text-slate-900">Return #{{ $return->id }}</h3>
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $return->statusLabel() }}</span>
                            </div>
                            <p class="mt-2 text-sm text-slate-500">{{ $return->order?->customer?->name }}</p>
                            <p class="text-sm text-slate-500">{{ $return->assignedDeliveryAgent?->name ? 'Pickup agent: '.$return->assignedDeliveryAgent->name : 'No pickup agent assigned yet' }}</p>
                            <p class="text-sm text-slate-500">Refund: {{ str_replace('_', ' ', $return->refund_status ?? 'pending') }}</p>
                        </div>
                        <p class="text-sm text-slate-500">{{ $return->created_at?->diffForHumans() }}</p>
                    </div>
                </a>
            @empty
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center text-slate-500">
                    No return requests yet.
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
