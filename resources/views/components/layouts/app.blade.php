@props(['title' => null, 'description' => 'Choose a specialist, pick a time and book your clinic visit online with CareNest.'])

@php
    $user = auth()->user();
    $pageTitle = $title ? "{$title} | CareNest" : 'CareNest | Book clinic appointments online';
    $navigation = [
        ['Home', url('/'), request()->is('/')],
        ['How it works', url('/').'#how-it-works', false],
        ['Specialties', url('/').'#specialties', false],
        ['Blog', route('blogs.index'), request()->routeIs('blogs.*')],
    ];
    $account = $user ? [
        ['My appointments', route('appointments'), 'heroicon-o-calendar-days'],
        ['Profile and security', route('profile'), 'heroicon-o-user'],
        ['User manual', route('user-manual.download'), 'heroicon-o-question-mark-circle'],
    ] : [];
    $contacts = array_filter([
        ['Call the clinic', config('clinic.phone') ? 'tel:'.preg_replace('/[^+\d]/', '', config('clinic.phone')) : null, 'heroicon-o-phone'],
        ['Email the clinic', config('clinic.email') ? 'mailto:'.config('clinic.email') : null, 'heroicon-o-envelope'],
        ['Message us on Messenger', config('clinic.messenger_url'), 'heroicon-o-chat-bubble-left-right'],
    ], fn (array $contact) => filled($contact[1]));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="CareNest">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('og-image.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <x-brand.head />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="relative bg-slate-50 text-slate-800 min-h-screen flex flex-col font-sans selection:bg-blue-200 selection:text-slate-900 antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:px-4 focus:py-2 focus:rounded-lg focus:bg-blue-700 focus:text-white focus:font-semibold">Skip to content</a>

    <header x-data="{ menu: false }" @keydown.escape.window="menu = false" class="fixed top-0 inset-x-0 z-50 bg-white/95 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 h-16 lg:h-20">
            <a href="{{ url('/') }}" class="flex items-center gap-2 rounded-xl" aria-label="CareNest home">
                <x-brand.mark class="w-10 h-10" />
                <span class="hidden min-[360px]:inline text-xl font-bold tracking-tight text-slate-900">CareNest</span>
            </a>

            <nav aria-label="Main" class="hidden lg:flex items-center gap-8 text-sm font-medium">
                @foreach ($navigation as [$label, $href, $current])
                    <a href="{{ $href }}" @if ($current) aria-current="page" @endif class="py-2 rounded transition-colors {{ $current ? 'text-blue-700 font-bold' : 'text-slate-700 hover:text-blue-700' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2 sm:gap-3">
                @auth
                    <livewire:notification-bell />

                    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false; $refs.toggle.focus()" class="relative hidden lg:block">
                        <button x-ref="toggle" type="button" @click="open = ! open" :aria-expanded="open" aria-controls="account-menu" class="flex items-center gap-2 p-1.5 pr-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 transition-colors">
                            <span class="w-8 h-8 rounded-lg bg-blue-100 text-blue-800 flex items-center justify-center font-extrabold text-sm" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                            <span class="text-xs font-semibold text-slate-800 max-w-[10rem] truncate">{{ $user->name }}</span>
                            @svg('heroicon-o-chevron-down', 'w-4 h-4 text-slate-600', ['aria-hidden' => 'true'])
                        </button>
                        <div id="account-menu" x-show="open" x-cloak x-transition.opacity class="absolute right-0 mt-2 w-60 rounded-2xl bg-white border border-slate-300 shadow-lg p-2">
                            <p class="px-3 py-2 border-b border-slate-200 mb-1 text-xs text-slate-600">Signed in as <span class="block font-bold text-slate-900 truncate">{{ $user->email }}</span></p>
                            @foreach ($account as [$label, $href, $icon])
                                <a href="{{ $href }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:text-blue-700 hover:bg-slate-100">@svg($icon, 'w-4 h-4 text-blue-700', ['aria-hidden' => 'true']) {{ $label }}</a>
                            @endforeach
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm text-rose-700 hover:bg-rose-50">@svg('heroicon-o-arrow-right-start-on-rectangle', 'w-4 h-4', ['aria-hidden' => 'true']) Log out</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hidden lg:inline-block px-2 py-2 rounded text-sm text-slate-700 hover:text-blue-700 font-medium">Log in</a>
                    <a href="{{ route('register') }}" class="hidden lg:inline-block px-2 py-2 rounded text-sm text-slate-700 hover:text-blue-700 font-medium">Register</a>
                @endauth

                <x-ui.button :href="route('booking')" size="sm" aria-label="Book an appointment"><span>Book<span class="hidden sm:inline"> appointment</span></span></x-ui.button>

                <button type="button" @click="menu = ! menu" :aria-expanded="menu" :aria-label="menu ? 'Close menu' : 'Open menu'" aria-label="Open menu" aria-controls="mobile-menu" class="lg:hidden p-2 rounded-xl text-slate-800 hover:bg-slate-100">
                    <span x-show="! menu">@svg('heroicon-o-bars-3', 'w-6 h-6', ['aria-hidden' => 'true'])</span>
                    <span x-show="menu" x-cloak>@svg('heroicon-o-x-mark', 'w-6 h-6', ['aria-hidden' => 'true'])</span>
                </button>
            </div>
        </div>

        <nav id="mobile-menu" aria-label="Mobile" x-show="menu" x-cloak x-transition.opacity class="lg:hidden border-t border-slate-200 bg-white px-4 py-4 max-h-[calc(100dvh-4rem)] overflow-y-auto">
            @foreach ($navigation as [$label, $href, $current])
                <a href="{{ $href }}" @click="menu = false" @if ($current) aria-current="page" @endif class="block px-3 py-3 rounded-xl font-medium hover:bg-slate-100 {{ $current ? 'text-blue-700' : 'text-slate-800' }}">{{ $label }}</a>
            @endforeach
            <div class="border-t border-slate-200 mt-3 pt-3">
                @auth
                    <p class="px-3 pb-2 text-xs text-slate-600 truncate">Signed in as {{ $user->email }}</p>
                    @foreach ($account as [$label, $href, $icon])
                        <a href="{{ $href }}" class="flex items-center gap-2.5 px-3 py-3 rounded-xl text-slate-800 font-medium hover:bg-slate-100">@svg($icon, 'w-5 h-5 text-blue-700', ['aria-hidden' => 'true']) {{ $label }}</a>
                    @endforeach
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left px-3 py-3 rounded-xl text-rose-700 font-medium hover:bg-rose-50">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="block px-3 py-3 rounded-xl text-slate-800 font-medium hover:bg-slate-100">Log in</a>
                    <a href="{{ route('register') }}" class="block px-3 py-3 rounded-xl text-slate-800 font-medium hover:bg-slate-100">Register</a>
                @endauth
            </div>
        </nav>
    </header>

    <main id="main" class="pt-16 lg:pt-20 flex-1">
        @if (\App\Support\DemoMode::active())
            <div class="bg-amber-100 text-amber-900 border-b border-amber-200 text-center text-sm font-semibold px-4 py-2">Demo site: sample data only. No real payment is taken and no visit is arranged.</div>
        @endif

        {{ $slot }}
    </main>

    <footer class="bg-white border-t border-slate-200 py-8 mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-slate-600">
            <p>&copy; {{ date('Y') }} CareNest. All rights reserved.</p>
            <div class="flex flex-wrap justify-center gap-x-6 gap-y-2">
                <a href="{{ route('user-manual.download') }}" class="py-1 hover:text-blue-700">User manual</a>
                <a href="{{ url('/admin') }}" class="py-1 hover:text-blue-700">Staff sign-in</a>
            </div>
        </div>
    </footer>

    @if ($contacts)
        <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false; $refs.toggle.focus()" class="fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-40 flex flex-col items-end gap-3">
            <div id="contact-menu" x-show="open" x-cloak x-transition.opacity class="flex flex-col gap-1 p-2 rounded-2xl bg-white border border-slate-300 shadow-lg">
                @foreach ($contacts as [$label, $href, $icon])
                    <a href="{{ $href }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm text-slate-800 hover:bg-slate-100">@svg($icon, 'w-5 h-5 text-blue-700', ['aria-hidden' => 'true']) {{ $label }}</a>
                @endforeach
            </div>
            <button x-ref="toggle" type="button" @click="open = ! open" :aria-expanded="open" aria-controls="contact-menu" aria-label="Contact the clinic" class="w-14 h-14 rounded-full bg-blue-700 text-white flex items-center justify-center shadow-lg">
                <span x-show="! open">@svg('heroicon-o-chat-bubble-oval-left-ellipsis', 'w-6 h-6', ['aria-hidden' => 'true'])</span>
                <span x-show="open" x-cloak>@svg('heroicon-o-x-mark', 'w-6 h-6', ['aria-hidden' => 'true'])</span>
            </button>
        </div>
    @endif

    @livewireScripts
</body>
</html>
