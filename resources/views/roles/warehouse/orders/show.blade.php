<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold text-slate-900">Warehouse Order View</h2>
                <p class="mt-1 text-sm text-slate-500">Order #{{ $order->id }}</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $order->trackingStatusLabel() }}</span>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[1fr,360px] lg:px-8">
            <div class="space-y-4">
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">Customer</p>
                    <h3 class="mt-2 text-xl font-semibold text-slate-900">{{ $order->customer?->name }}</h3>
                    <p class="mt-4 text-sm text-slate-600">{{ $order->shipping_address }}</p>
                    <p class="mt-2 text-sm text-slate-600">{{ $order->phone }}</p>
                </div>

                @foreach ($order->items as $item)
                    <div class="rounded-3xl bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-semibold text-slate-900">{{ $item->product->name }}</h4>
                                <p class="text-sm text-slate-500">Qty {{ $item->quantity }}</p>
                            </div>
                            <p class="font-semibold text-slate-900">Rs. {{ number_format($item->price, 2) }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="space-y-4">
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Actions</h3>
                    <div class="mt-4 space-y-3">
                        @if ($order->status === 'pending')
                            <form method="POST" action="{{ route('warehouse.orders.confirm', $order->id) }}">
                                @csrf
                                @method('PUT')
                                <button class="w-full rounded-full bg-slate-900 px-5 py-3 font-semibold text-white">Confirm Order</button>
                            </form>
                        @endif

                        @if ($order->status === 'confirmed')
                            <form method="POST" action="{{ route('warehouse.orders.pack', $order->id) }}">
                                @csrf
                                @method('PUT')
                                <button class="w-full rounded-full bg-amber-400 px-5 py-3 font-semibold text-slate-900">Pack Order</button>
                            </form>
                        @endif

                        @if ($order->status === 'packed')
                            <form method="POST" action="{{ route('warehouse.orders.undo-pack', $order->id) }}">
                                @csrf
                                @method('PUT')
                                <button class="w-full rounded-full border border-slate-300 px-5 py-3 font-semibold text-slate-700">Undo Packing</button>
                            </form>
                        @endif
                    </div>

                    <div class="mt-4 text-sm text-slate-600">
                        Packed at: {{ $order->packed_at?->format('d M Y h:i A') ?? 'Not packed yet' }}
                    </div>
                </div>

                @if (! in_array($order->status, ['pending', 'confirmed', 'delivered'], true))
                    <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Assign Delivery Agent</h3>
                    <p class="mt-2 text-sm text-slate-500">Only agents without another active assigned delivery are listed.</p>

                    <form method="POST" action="{{ route('warehouse.orders.assign-agent', $order->id) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PUT')
                        <select name="delivery_agent_id" class="w-full rounded-2xl border-slate-300">
                            <option value="">Choose delivery agent</option>
                            @foreach ($availableAgents as $agent)
                                <option value="{{ $agent->id }}" @selected(old('delivery_agent_id', $order->shipment?->delivery_agent_id) == $agent->id)>
                                    {{ $agent->name }}
                                </option>
                            @endforeach
                        </select>
                        <button class="w-full rounded-full bg-slate-900 px-5 py-3 font-semibold text-white">Assign Agent</button>
                    </form>

                    <div class="mt-4 text-sm text-slate-600">
                        Current agent: {{ $order->shipment?->deliveryAgent?->name ?? 'Not assigned' }}
                    </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
