<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold text-slate-900">Your Cart</h2>
    </x-slot>
    <div class="py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-[1fr,360px]">
                <div class="space-y-4">
                    @forelse ($items as $item)
                        @php
                            $imagePath = $item->product->image_url
                                ? asset('images/' . $item->product->image_url)
                                : 'https://placehold.co/300x220/e2e8f0/0f172a?text=Product';
                        @endphp
                        <div class="flex flex-col gap-4 rounded-[2rem] border border-slate-200 bg-white p-5 shadow-sm md:flex-row md:items-center">
                            <img src="{{ $imagePath }}" class="h-24 w-24 rounded-2xl object-cover" alt="{{ $item->product->name }}">
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-slate-900">{{ $item->product->name }}</h3>
                                <p class="text-sm text-slate-500">Rs. {{ number_format($item->product->price, 2) }}</p>
                            </div>
                            <form method="POST" action="{{ route('cart.update', $item->id) }}" class="flex items-center gap-3">
                                @csrf
                                @method('PUT')
                                <input type="number" min="1" name="quantity" value="{{ $item->quantity }}" class="w-24 rounded-xl border-slate-300">
                                <button class="rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Update</button>
                            </form>
                            <form method="POST" action="{{ route('cart.remove', $item->id) }}">
                                @csrf
                                @method('DELETE')
                                <button class="text-sm font-semibold text-rose-600">Remove</button>
                            </form>
                        </div>
                    @empty
                        <div class="rounded-[2rem] border border-dashed border-slate-300 bg-white px-6 py-16 text-center text-slate-500">
                            Your cart is empty.
                        </div>
                    @endforelse
                </div>
                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Order Summary</h3>
                    <div class="mt-6 flex items-center justify-between text-sm text-slate-600">
                        <span>Total</span>
                        <span class="text-lg font-semibold text-slate-900">Rs. {{ number_format($total, 2) }}</span>
                    </div>
                    @if ($items->isNotEmpty())
                        <a href="{{ route('checkout') }}" class="mt-6 block rounded-full bg-slate-900 px-5 py-3 text-center font-semibold text-white">Proceed to checkout</a>
                    @else
                        <button type="button" disabled class="mt-6 block w-full cursor-not-allowed rounded-full bg-slate-300 px-5 py-3 text-center font-semibold text-white">
                            Proceed to checkout
                        </button>
                        <p class="mt-3 text-sm text-slate-500">Add at least one item before checkout.</p>
                    @endif
                    <form method="POST" action="{{ route('cart.clear') }}" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <button class="w-full rounded-full border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700">Clear cart</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
