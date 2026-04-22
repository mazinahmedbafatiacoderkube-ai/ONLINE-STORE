<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold text-slate-900">Checkout</h2>
    </x-slot>
    <div class="py-10">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[1fr,360px] lg:px-8">
            <form method="POST" action="{{ route('orders.store') }}" class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                @csrf
                <div class="space-y-5">
                    <div>
                        <label class="text-sm font-medium text-slate-700">Shipping address</label>
                        <textarea name="shipping_address" rows="4" class="mt-2 w-full rounded-2xl border-slate-300">{{ old('shipping_address') }}</textarea>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="mt-2 w-full rounded-2xl border-slate-300">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700">Payment method</label>
                        <select name="payment_method" class="mt-2 w-full rounded-2xl border-slate-300">
                            <option value="cod">Cash on Delivery</option>
                            <option value="card">Card</option>
                            <option value="upi">UPI</option>
                        </select>
                    </div>
                    <button class="rounded-full bg-slate-900 px-6 py-3 font-semibold text-white">Confirm order</button>
                </div>
            </form>
            <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900">Summary</h3>
                <div class="mt-5 space-y-3">
                    @foreach ($items as $item)
                        <div class="flex items-center justify-between text-sm text-slate-600">
                            <span>{{ $item->product->name }} x {{ $item->quantity }}</span>
                            <span>Rs. {{ number_format($item->product->price * $item->quantity, 2) }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-6 flex items-center justify-between border-t pt-4">
                    <span class="text-sm text-slate-500">Total</span>
                    <span class="text-lg font-semibold text-slate-900">Rs. {{ number_format($total, 2) }}</span>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
