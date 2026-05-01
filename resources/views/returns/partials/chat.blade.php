@php($chatThread = $return->chat)

@if ($chatThread)
    <div class="rounded-3xl bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Support Chat</h3>
                <p class="mt-1 text-sm text-slate-500">Warehouse manager and customer can chat here.</p>
            </div>
        </div>

        <div class="mt-5 space-y-3">
            @forelse ($chatThread->messages->sortBy('created_at') as $message)
                <div class="rounded-2xl {{ $message->sender_id === auth()->id() ? 'bg-slate-900 text-white' : 'bg-slate-50 text-slate-900' }} px-4 py-3">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-semibold">{{ $message->sender?->name ?? 'Unknown user' }}</p>
                        <p class="text-[11px] uppercase tracking-[0.2em] {{ $message->sender_id === auth()->id() ? 'text-slate-300' : 'text-slate-400' }}">
                            {{ $message->created_at->diffForHumans() }}
                        </p>
                    </div>
                    <p class="mt-2 text-sm leading-6">{{ $message->message }}</p>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">
                    No messages yet.
                </div>
            @endforelse
        </div>

        @if ($return->is_active)
            <form method="POST" action="{{ route('returns.chat.store', $return) }}" class="mt-5 space-y-3">
                @csrf
                <textarea name="message" rows="3" class="w-full rounded-2xl border-slate-300" placeholder="Write a message..."></textarea>
                <button class="rounded-full bg-slate-900 px-5 py-3 text-sm font-semibold text-white">
                    Send Message
                </button>
            </form>
        @else
            <p class="mt-5 text-sm text-slate-500">Chat is locked because this return request is disabled.</p>
        @endif
    </div>
@endif
