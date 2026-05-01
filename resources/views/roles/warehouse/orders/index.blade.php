<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-2xl font-semibold text-slate-900">{{ $title }}</h2>
            <div class="flex gap-3">
                <a href="{{ route('warehouse.orders.pending') }}" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Pending</a>
                <a href="{{ route('warehouse.orders.confirmed') }}" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Confirmed</a>
                <a href="{{ route('warehouse.orders.index') }}" class="rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white">All Orders</a>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @foreach ($orders as $order)
                <div class="rounded-3xl bg-white p-5 shadow-sm">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-3">
                                <h3 class="font-semibold text-slate-900">Order #{{ $order->id }}</h3>
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $order->trackingStatusLabel() }}</span>
                            </div>
                            <p class="mt-2 text-sm text-slate-500">{{ $order->customer?->name }}</p>
                            <p class="text-sm text-slate-500">
                                {{ $order->shipment?->deliveryAgent?->name ? 'Assigned to '.$order->shipment->deliveryAgent->name : 'No delivery agent assigned yet' }}
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <a href="{{ route('warehouse.orders.details', $order->id) }}" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Details</a>

                            @if ($order->status === 'pending')
                                <form method="POST" action="{{ route('warehouse.orders.confirm', $order->id) }}">
                                    @csrf
                                    @method('PUT')
                                    <button class="rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Confirm</button>
                                </form>
                            @endif

                            @if ($order->status === 'confirmed')
                                <form method="POST" action="{{ route('warehouse.orders.pack', $order->id) }}">
                                    @csrf
                                    @method('PUT')
                                    <button class="rounded-full bg-amber-400 px-4 py-2 text-sm font-semibold text-slate-900">Pack</button>
                                </form>
                            @endif

                            @if ($order->status === 'packed')
                                <form method="POST" action="{{ route('warehouse.orders.undo-pack', $order->id) }}">
                                    @csrf
                                    @method('PUT')
                                    <button class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Undo Pack</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
