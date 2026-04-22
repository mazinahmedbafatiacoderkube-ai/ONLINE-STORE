<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold text-slate-900">Delivery Dashboard</h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto grid max-w-7xl gap-4 px-4 sm:px-6 lg:grid-cols-4 lg:px-8">
            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500">Assigned</p>
                <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $assignedCount }}</div>
            </div>
            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500">In Progress</p>
                <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $progressCount }}</div>
            </div>
            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500">Completed</p>
                <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $completedCount }}</div>
            </div>
            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-500">Return Pickups</p>
                <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $returnCount }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
