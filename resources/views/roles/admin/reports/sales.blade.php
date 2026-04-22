<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold text-slate-900">Sales Reports</h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">Net Revenue</p>
                    <p class="mt-2 text-3xl font-semibold text-slate-900">Rs. {{ number_format($totalRevenue, 2) }}</p>
                </div>
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">Refunded Revenue</p>
                    <p class="mt-2 text-3xl font-semibold text-rose-600">Rs. {{ number_format($refundedRevenue, 2) }}</p>
                </div>
            </div>

            <div class="overflow-hidden rounded-3xl bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Order</th>
                            <th class="px-4 py-3 text-left">Amount</th>
                            <th class="px-4 py-3 text-left">Payment Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="border-t">
                                <td class="px-4 py-3">#{{ $order->id }}</td>
                                <td class="px-4 py-3">Rs. {{ number_format($order->total_amount, 2) }}</td>
                                <td class="px-4 py-3 text-emerald-700">paid</td>
                            </tr>
                        @endforeach
                        @foreach ($refundedOrders as $order)
                            <tr class="border-t bg-rose-50/60">
                                <td class="px-4 py-3">#{{ $order->id }}</td>
                                <td class="px-4 py-3">- Rs. {{ number_format($order->total_amount, 2) }}</td>
                                <td class="px-4 py-3 text-rose-700">refunded</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
