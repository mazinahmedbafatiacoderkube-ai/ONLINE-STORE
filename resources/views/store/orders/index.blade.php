<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold text-slate-900">My Orders</h2>
    </x-slot>
    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @foreach ($orders as $order)
                <a href="{{ route('orders.show', $order->id) }}" class="block rounded-[2rem] border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">Order #{{ $order->id }}</h3>
                            <p class="text-sm text-slate-500">{{ $order->items->count() }} items</p>
                        </div>
                        <div class="text-right">
                            <p class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase text-slate-700">{{ str_replace('_', ' ', $order->status) }}</p>
                            <p class="mt-2 text-sm font-semibold text-slate-900">Rs. {{ number_format($order->total_amount, 2) }}</p>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</x-app-layout>
