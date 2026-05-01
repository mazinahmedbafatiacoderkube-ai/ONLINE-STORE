<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Updates</p>
                <h2 class="text-2xl font-semibold text-slate-900">Notifications</h2>
            </div>

            @if ($notifications->count() > 0)
                <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                    @csrf
                    <button type="submit" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                        Mark all as read
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-5xl space-y-4 px-4 sm:px-6 lg:px-8">
            @forelse ($notifications as $notification)
                <div class="rounded-[2rem] border {{ $notification->is_read ? 'border-slate-200 bg-white' : 'border-orange-200 bg-orange-50/60' }} p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center gap-3">
                                <p class="text-lg font-semibold text-slate-900">
                                    {{ $notification->title ?: 'Notification' }}
                                </p>
                                <span class="rounded-full bg-slate-900 px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-white">
                                    {{ str_replace('_', ' ', $notification->type ?: 'general') }}
                                </span>
                                @unless ($notification->is_read)
                                    <span class="rounded-full bg-orange-500 px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-white">
                                        New
                                    </span>
                                @endunless
                            </div>

                            <p class="text-sm leading-6 text-slate-600">{{ $notification->message }}</p>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
                        </div>

                        @unless ($notification->is_read)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf
                                <button type="submit" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                                    Mark as read
                                </button>
                            </form>
                        @endunless
                    </div>
                </div>
            @empty
                <div class="rounded-[2rem] border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500 shadow-sm">
                    No notifications yet.
                </div>
            @endforelse

            <div>
                {{ $notifications->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
