<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-[0.3em] text-slate-500">{{ str_replace('_', ' ', $dashboardRole) }}</p>
                <h2 class="font-semibold text-2xl text-gray-800 leading-tight">
                    {{ __('Dashboard') }}
                </h2>
            </div>
            @if ($dashboardRole === 'user')
                <a href="{{ route('products.index') }}" class="rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white">
                    Browse store
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                @foreach ($stats as $label => $value)
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="text-sm text-slate-500">{{ $label }}</p>
                        <p class="mt-2 text-3xl font-semibold text-slate-900">{{ $value }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-8 grid gap-8 lg:grid-cols-[1.2fr,0.8fr]">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-slate-900">Recent activity</h3>
                        <span class="text-sm text-slate-500">Latest records</span>
                    </div>

                    <div class="mt-6 space-y-4">
                        @forelse ($recentOrders as $record)
                            <div class="rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="font-medium text-slate-900">
                                            @if ($dashboardRole === 'delivery_agent')
                                                Shipment #{{ $record->id }}
                                            @else
                                                Order #{{ $record->id }}
                                            @endif
                                        </p>
                                        <p class="text-sm text-slate-500">
                                            @if ($dashboardRole === 'delivery_agent')
                                                {{ optional($record->order?->customer)->name ?? 'Customer unavailable' }}
                                            @else
                                                {{ optional($record->customer)->name ?? 'Customer order' }}
                                            @endif
                                        </p>
                                    </div>
                                    <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold uppercase tracking-wide text-slate-700">
                                        @if ($dashboardRole === 'delivery_agent')
                                            {{ str_replace('_', ' ', $record->status ?? 'n/a') }}
                                        @else
                                            {{ $record->trackingStatusLabel() }}
                                        @endif
                                    </span>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">No recent activity yet.</p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Quick actions</h3>
                    <div class="mt-6 space-y-3">
                        @foreach ($actions as $action)
                            <a href="{{ route($action['route']) }}" class="block rounded-2xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white">
                                {{ $action['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
