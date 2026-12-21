<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false; $refs.toggle.focus()" class="relative">
    <button x-ref="toggle" type="button" @click="open = ! open" :aria-expanded="open" aria-controls="notifications"
        aria-label="Notifications, {{ $unreadCount }} unread" class="relative p-2 text-slate-300 hover:text-white rounded-xl hover:bg-slate-800 transition-colors">
        @svg('heroicon-o-bell', 'w-6 h-6', ['aria-hidden' => 'true'])
        @if ($unreadCount > 0)
            <span class="absolute top-0.5 right-0.5 flex h-4 min-w-4 px-1 items-center justify-center rounded-full bg-rose-700 text-[10px] font-bold text-white" aria-hidden="true">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </button>

    <!-- On phones the panel spans the header, so it cannot run off the screen. -->
    <div id="notifications" x-show="open" x-cloak x-transition.opacity
        class="fixed inset-x-4 top-[4.5rem] sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-96 rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl p-2">
        <div class="flex items-center justify-between px-3 py-2 border-b border-slate-800 mb-2">
            <h2 class="text-sm font-bold text-white">Notifications</h2>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="py-1 text-xs text-cyan-400 hover:text-cyan-300 font-semibold">Mark all as read</button>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto space-y-1.5">
            @forelse ($notifications as $notification)
                <button type="button" wire:key="notification-{{ $notification['id'] }}" wire:click="markAsRead({{ $notification['id'] }})"
                    class="block w-full text-left p-3 rounded-xl transition-colors hover:bg-slate-800 {{ $notification['is_read'] ? '' : 'bg-slate-800/60 border border-slate-700' }}">
                    <span class="flex items-center justify-between gap-3 mb-1">
                        <span class="text-xs font-bold {{ $notification['is_read'] ? 'text-slate-300' : 'text-cyan-300' }}">{{ $notification['title'] }}@unless ($notification['is_read'])<span class="sr-only"> (unread)</span>@endunless</span>
                        <span class="text-[11px] text-slate-400 shrink-0">{{ $notification['created_at_human'] }}</span>
                    </span>
                    <span class="block text-xs text-slate-300 leading-normal">{{ $notification['message'] }}</span>
                </button>
            @empty
                <p class="py-8 text-center text-slate-400 text-xs">No notifications yet.</p>
            @endforelse
        </div>
    </div>
</div>
