<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold text-slate-900">Returns</h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @forelse ($returns as $return)
                <a href="{{ route('shipping.returns.details', $return->id) }}" class="block rounded-3xl bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h3 class="font-semibold text-slate-900">Return #{{ $return->id }}</h3>
                            <p class="text-sm text-slate-500">{{ $return->order?->customer?->name }}</p>
                            <p class="text-sm text-slate-500">{{ $return->assignedDeliveryAgent?->name ? 'Pickup agent: '.$return->assignedDeliveryAgent->name : 'Awaiting pickup assignment' }}</p>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">{{ $return->statusLabel() }}</span>
                    </div>
                </a>
            @empty
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center text-slate-500">
                    No returns available.
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
