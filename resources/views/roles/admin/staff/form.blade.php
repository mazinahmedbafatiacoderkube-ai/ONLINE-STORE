<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-semibold text-slate-900">{{ $staffMember ? 'Edit Staff' : 'Create Staff' }}</h2></x-slot>
    <div class="py-10"><div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
        <form method="POST" action="{{ $staffMember ? route('admin.staff.update', $staffMember->id) : route('admin.staff.store') }}" class="rounded-3xl bg-white p-6 shadow-sm">
            @csrf
            @if ($staffMember) @method('PUT') @endif
            <div class="grid gap-5">
                <input type="text" name="name" value="{{ old('name', $staffMember->name ?? '') }}" placeholder="Name" class="rounded-2xl border-slate-300" required>
                <input type="email" name="email" value="{{ old('email', $staffMember->email ?? '') }}" placeholder="Email" class="rounded-2xl border-slate-300" required>
                <select name="role" class="rounded-2xl border-slate-300" required>
                    @foreach (['warehouse_manager' => 'Warehouse Manager', 'shipping_manager' => 'Shipping Manager', 'delivery_agent' => 'Delivery Agent'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $staffMember->role ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <input type="password" name="password" placeholder="{{ $staffMember ? 'New password (optional)' : 'Password' }}" class="rounded-2xl border-slate-300" {{ $staffMember ? '' : 'required' }}>
                <button type="submit" class="rounded-full bg-slate-900 px-5 py-3 font-semibold text-white">{{ $staffMember ? 'Update Staff' : 'Create Staff' }}</button>
            </div>
        </form>
    </div></div>
</x-app-layout>
