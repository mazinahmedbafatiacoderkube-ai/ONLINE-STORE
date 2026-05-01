<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold text-slate-900">Return Details</h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm text-slate-500">Return #{{ $return->id }}</p>
                        <h3 class="mt-1 text-xl font-semibold text-slate-900">{{ $return->order?->customer?->name }}</h3>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $return->statusLabel() }}</span>
                </div>
                <p class="mt-6 text-sm text-slate-500">Reason</p>
                <p class="mt-2 text-slate-900">{{ $return->reason }}</p>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Pickup Progress</h3>
                    <div class="mt-4 space-y-3 text-sm text-slate-600">
                        <p>Assigned agent: {{ $return->assignedDeliveryAgent?->name ?? 'Not assigned' }}</p>
                        <p>Picked up by: {{ $return->pickupAgent?->name ?? 'Pending' }}</p>
                        <p>Pickup assigned: {{ $return->pickup_assigned_at?->format('d M Y h:i A') ?? 'Pending' }}</p>
                        <p>Picked up: {{ $return->picked_up_at?->format('d M Y h:i A') ?? 'Pending' }}</p>
                        <p>Delivered to warehouse: {{ $return->delivered_to_warehouse_at?->format('d M Y h:i A') ?? 'Pending' }}</p>
                    </div>
                </div>

                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Refund Progress</h3>
                    <div class="mt-4 space-y-3 text-sm text-slate-600">
                        <p>Payment status: {{ str_replace('_', ' ', $return->order?->payment_status ?? 'pending') }}</p>
                        <p>Refund timestamp: {{ $return->refunded_at?->format('d M Y h:i A') ?? 'Pending' }}</p>
                        <p>Refund status: {{ str_replace('_', ' ', $return->refund_status ?? 'pending') }}</p>
                        <p>Refund processed by: {{ $return->refundProcessor?->name ?? 'Pending' }}</p>
                        <p class="text-slate-500">Warehouse management assigns pickup. Delivery agents can complete refunds for assigned returns.</p>
                    </div>
                </div>
            </div>

            @if ($return->is_active && $return->status === 'pending')
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <form method="POST" action="{{ route('shipping.returns.reject', $return->id) }}">
                        @csrf
                        @method('PUT')
                        <button class="rounded-full bg-rose-600 px-5 py-3 font-semibold text-white">Reject Return</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
