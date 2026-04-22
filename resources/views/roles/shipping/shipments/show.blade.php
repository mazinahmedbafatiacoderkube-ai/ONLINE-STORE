<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold text-slate-900">Shipment Details</h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[1fr,360px] lg:px-8">
            <div class="space-y-4">
                <div class="rounded-3xl bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-500">Tracking Number</p>
                    <h3 class="text-xl font-semibold text-slate-900">{{ $shipment->tracking_number }}</h3>
                    <div class="mt-6 space-y-3">
                        @foreach ($shipment->logs as $log)
                            <div class="rounded-2xl bg-slate-50 px-4 py-3 text-sm text-slate-700">{{ $log->status }} by {{ $log->updater?->name }}</div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900">Assign Delivery Agent</h3>
                <form method="POST" action="{{ route('shipping.assign-agent', $shipment->id) }}" class="mt-4 space-y-3">
                    @csrf
                    <select name="delivery_agent_id" class="w-full rounded-2xl border-slate-300">
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected($shipment->delivery_agent_id === $agent->id)>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                    <button class="w-full rounded-full bg-slate-900 px-5 py-3 font-semibold text-white">Assign Agent</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
