<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold text-slate-900">Return #{{ $return->id }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $return->statusLabel() }}</p>
            </div>
            <a href="{{ route('warehouse.returns') }}" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Back to Returns</a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[1fr,360px] lg:px-8">
            <div class="space-y-4">
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">Customer</p>
                    <h3 class="mt-2 text-xl font-semibold text-slate-900">{{ $return->order?->customer?->name }}</h3>
                    <p class="mt-4 text-sm text-slate-600">{{ $return->order?->shipping_address }}</p>
                    <p class="mt-2 text-sm text-slate-600">{{ $return->order?->phone }}</p>
                </div>

                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">Reason</p>
                    <p class="mt-2 text-slate-900">{{ $return->reason }}</p>
                </div>

                @foreach ($return->order->items as $item)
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
                    <h3 class="text-lg font-semibold text-slate-900">Pickup Assignment</h3>
                    <p class="mt-2 text-sm text-slate-500">Assign one delivery agent to collect the returned items and bring them back to the warehouse.</p>

                    <form method="POST" action="{{ route('warehouse.returns.assign-agent', $return->id) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PUT')
                        <select name="delivery_agent_id" class="w-full rounded-2xl border-slate-300">
                            <option value="">Choose delivery agent</option>
                            @foreach ($availableAgents as $agent)
                                <option value="{{ $agent->id }}" @selected(old('delivery_agent_id', $return->assigned_delivery_agent_id) == $agent->id)>{{ $agent->name }}</option>
                            @endforeach
                        </select>
                        <button class="w-full rounded-full bg-slate-900 px-5 py-3 font-semibold text-white" @disabled(! in_array($return->status, ['pending', 'pickup_assigned'], true))>
                            Assign Return Pickup Agent
                        </button>
                    </form>

                    <div class="mt-4 text-sm text-slate-600">
                        Current agent: {{ $return->assignedDeliveryAgent?->name ?? 'Not assigned' }}
                    </div>
                </div>

                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Return Progress</h3>
                    <div class="mt-4 space-y-3 text-sm text-slate-600">
                        <p>Requested: {{ $return->created_at?->format('d M Y h:i A') }}</p>
                        <p>Pickup assigned: {{ $return->pickup_assigned_at?->format('d M Y h:i A') ?? 'Pending' }}</p>
                        <p>Picked up: {{ $return->picked_up_at?->format('d M Y h:i A') ?? 'Pending' }}</p>
                        <p>Delivered to warehouse: {{ $return->delivered_to_warehouse_at?->format('d M Y h:i A') ?? 'Pending' }}</p>
                        <p>Refund status: {{ $return->order->payment_status === 'refunded' ? 'Refund completed' : 'No refund recorded yet' }}</p>
                    </div>
                </div>

                @if (! in_array($return->status, ['rejected', 'delivered_to_warehouse'], true))
                    <div class="rounded-3xl bg-white p-6 shadow-sm">
                        <h3 class="text-lg font-semibold text-slate-900">Request Control</h3>
                        <form method="POST" action="{{ route('warehouse.returns.reject', $return->id) }}" class="mt-4">
                            @csrf
                            @method('PUT')
                            <button class="w-full rounded-full bg-rose-600 px-5 py-3 font-semibold text-white">Reject Return Request</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
