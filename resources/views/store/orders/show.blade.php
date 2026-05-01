<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-2xl font-semibold text-slate-900">Order #{{ $order->id }}</h2>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase text-slate-700">{{ str_replace('_', ' ', $order->status) }}</span>
        </div>
    </x-slot>
    <div class="py-10">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[1fr,360px] lg:px-8">
            <div class="space-y-4">
                @foreach ($order->items as $item)
                    <div class="rounded-[2rem] border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="font-semibold text-slate-900">{{ $item->product->name }}</h3>
                                <p class="text-sm text-slate-500">Qty: {{ $item->quantity }}</p>
                            </div>
                            <p class="font-semibold text-slate-900">Rs. {{ number_format($item->price, 2) }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900">Order Details</h3>
                <dl class="mt-5 space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Shipping Address</dt><dd class="text-right text-slate-900">{{ $order->shipping_address }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Phone</dt><dd class="text-right text-slate-900">{{ $order->phone }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Payment Status</dt><dd class="text-right text-slate-900">{{ $order->payment_status }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Total</dt><dd class="text-right text-slate-900 font-semibold">Rs. {{ number_format($order->total_amount, 2) }}</dd></div>
                </dl>

                @if ($order->returnRequest)
                    <div class="mt-6 rounded-2xl bg-slate-50 px-4 py-4 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-semibold text-slate-900">Return Request</p>
                            <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700">{{ $order->returnRequest->statusLabel() }}</span>
                        </div>
                        <p class="mt-3 text-slate-600">{{ $order->returnRequest->reason }}</p>
                        <div class="mt-3 space-y-2 text-slate-600">
                            <p>Assigned pickup agent: {{ $order->returnRequest->assignedDeliveryAgent?->name ?? 'Pending assignment' }}</p>
                            <p>Picked up by: {{ $order->returnRequest->pickupAgent?->name ?? 'Not picked up yet' }}</p>
                            <p>Refund status: {{ str_replace('_', ' ', $order->returnRequest->refund_status ?? 'pending') }}</p>
                            <p>Refund processed by: {{ $order->returnRequest->refundProcessor?->name ?? 'Pending' }}</p>
                            <p>Return availability: {{ $order->returnRequest->is_active ? 'Active' : 'Disabled by warehouse' }}</p>
                        </div>
                    </div>
                @endif

                @if ($order->status === 'delivered' && ! $order->returnRequest)
                    <form method="POST" action="{{ route('orders.return', $order->id) }}" class="mt-4 space-y-3">
                        @csrf
                        <textarea name="reason" rows="3" class="w-full rounded-2xl border-slate-300" placeholder="Reason for return"></textarea>
                        <button class="w-full rounded-full border border-slate-300 px-5 py-3 font-semibold text-slate-700">Request return</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($order->returnRequest?->chat)
            <div class="mx-auto mt-8 max-w-7xl px-4 sm:px-6 lg:px-8">
                @php($return = $order->returnRequest)
                @include('returns.partials.chat')
            </div>
        @endif
    </div>
</x-app-layout>
