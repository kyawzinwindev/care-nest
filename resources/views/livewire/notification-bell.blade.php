<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false; $refs.toggle.focus()" class="relative">
    <button x-ref="toggle" type="button" @click="open = ! open" :aria-expanded="open" aria-controls="notifications"
        aria-label="Notifications, {{ $unreadCount }} unread" class="relative p-2 text-slate-700 hover:text-navy-700 rounded-xl hover:bg-slate-100 transition-colors">
        @svg('heroicon-o-bell', 'w-6 h-6', ['aria-hidden' => 'true'])
        @if ($unreadCount > 0)
            <span class="absolute top-0.5 right-0.5 flex h-4 min-w-4 px-1 items-center justify-center rounded-full bg-rose-700 text-[10px] font-bold text-white" aria-hidden="true">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </button>

    <!-- On phones the panel spans the header, so it cannot run off the screen. -->
    <div id="notifications" x-show="open" x-cloak x-transition.opacity
        class="fixed inset-x-4 top-[4.5rem] sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-96 rounded-2xl bg-white border border-slate-300 shadow-lg p-2">
        <div class="flex items-center justify-between px-3 py-2 border-b border-slate-200 mb-2">
            <h2 class="text-sm font-bold text-slate-900">Notifications</h2>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="py-1 text-xs text-navy-700 underline underline-offset-4 hover:text-navy-500 font-semibold">Mark all as read</button>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto space-y-1.5">
            @forelse ($notifications as $notification)
                <button type="button" wire:key="notification-{{ $notification['id'] }}" wire:click="markAsRead({{ $notification['id'] }})"
                    class="block w-full text-left p-3 rounded-xl transition-colors hover:bg-slate-100 {{ $notification['is_read'] ? '' : 'bg-navy-50 border border-slate-300' }}">
                    <span class="flex items-center justify-between gap-3 mb-1">
                        <span class="text-xs font-bold {{ $notification['is_read'] ? 'text-slate-700' : 'text-navy-700' }}">{{ $notification['title'] }}@unless ($notification['is_read'])<span class="sr-only"> (unread)</span>@endunless</span>
                        <span class="text-[11px] text-slate-600 shrink-0">{{ $notification['created_at_human'] }}</span>
                    </span>
                    <span class="block text-xs text-slate-700 leading-normal">{{ $notification['message'] }}</span>
                </button>
            @empty
                <p class="py-8 text-center text-slate-600 text-xs">No notifications yet.</p>
            @endforelse
        </div>
    </div>
</div>
