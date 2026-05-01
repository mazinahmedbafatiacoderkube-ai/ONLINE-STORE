<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold text-slate-900">Return Pickup #{{ $return->id }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $return->statusLabel() }}</p>
            </div>
            <a href="{{ route('delivery.returns') }}" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Back to Return Pickups</a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[1fr,360px] lg:px-8">
            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900">Items to Collect</h3>
                <div class="mt-5 space-y-3">
                    @foreach ($return->order->items as $item)
                        <div class="rounded-2xl bg-slate-50 px-4 py-3">
                            {{ $item->product->name }} x {{ $item->quantity }}
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 rounded-2xl bg-slate-50 px-4 py-4">
                    <p class="text-sm text-slate-500">Customer</p>
                    <p class="mt-1 font-semibold text-slate-900">{{ $return->order?->customer?->name }}</p>
                    <p class="mt-3 text-sm text-slate-600">{{ $return->order?->shipping_address }}</p>
                    <p class="mt-2 text-sm text-slate-600">{{ $return->order?->phone }}</p>
                </div>

                <div class="mt-6 rounded-2xl bg-slate-50 px-4 py-4">
                    <p class="text-sm text-slate-500">Return reason</p>
                    <p class="mt-1 text-slate-900">{{ $return->reason }}</p>
                </div>
            </div>

            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900">Pickup Actions</h3>
                <div class="mt-4 space-y-3">
                    @if ($return->is_active && $return->status === 'pickup_assigned')
                        <form method="POST" action="{{ route('delivery.returns.picked-up', $return->id) }}">
                            @csrf
                            @method('PUT')
                            <button class="w-full rounded-full bg-amber-400 px-5 py-3 font-semibold text-slate-900">Mark Picked Up</button>
                        </form>
                    @endif

                    @if ($return->is_active && $return->status === 'picked_up')
                        <form method="POST" action="{{ route('delivery.returns.delivered-to-warehouse', $return->id) }}">
                            @csrf
                            @method('PUT')
                            <button class="w-full rounded-full bg-emerald-600 px-5 py-3 font-semibold text-white">Delivered to Warehouse</button>
                        </form>
                    @endif
                </div>

                <div class="mt-6 space-y-3 text-sm text-slate-600">
                    <p>Assigned: {{ $return->pickup_assigned_at?->format('d M Y h:i A') ?? 'Pending' }}</p>
                    <p>Picked up: {{ $return->picked_up_at?->format('d M Y h:i A') ?? 'Pending' }}</p>
                    <p>Delivered to warehouse: {{ $return->delivered_to_warehouse_at?->format('d M Y h:i A') ?? 'Pending' }}</p>
                    <p>Picked up by: {{ $return->pickupAgent?->name ?? 'Pending' }}</p>
                    <p>Refund: {{ str_replace('_', ' ', $return->refund_status ?? 'pending') }}</p>
                    <p>Refund processed by: {{ $return->refundProcessor?->name ?? 'Pending' }}</p>
                </div>

                @if ($return->is_active && $return->refund_status !== 'completed' && $return->order->payment_status === 'paid')
                    <form method="POST" action="{{ route('delivery.returns.complete-refund', $return->id) }}" class="mt-4">
                        @csrf
                        @method('PUT')
                        <button class="w-full rounded-full bg-slate-900 px-5 py-3 font-semibold text-white">Mark Refund Completed</button>
                    </form>
                @elseif (! $return->is_active)
                    <p class="mt-4 text-sm text-slate-500">This return request is disabled. No more actions are allowed.</p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
