<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-semibold text-slate-900">Staff Management</h2>
            <a href="{{ route('admin.staff.create') }}" class="rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Add Staff</a>
        </div>
    </x-slot>
    <div class="py-10"><div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-3xl border bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50"><tr><th class="px-4 py-3 text-left">Name</th><th class="px-4 py-3 text-left">Email</th><th class="px-4 py-3 text-left">Role</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($staff as $member)
                        <tr>
                            <td class="px-4 py-3">{{ $member->name }}</td>
                            <td class="px-4 py-3">{{ $member->email }}</td>
                            <td class="px-4 py-3">{{ str_replace('_', ' ', $member->role) }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.staff.edit', $member->id) }}" class="mr-3 font-semibold text-slate-700">Edit</a>
                                <form method="POST" action="{{ route('admin.staff.delete', $member->id) }}" class="inline">@csrf @method('DELETE')<button class="font-semibold text-rose-600">Delete</button></form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div></div>
</x-app-layout>
