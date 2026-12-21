<x-layouts.app>
    <section class="min-h-[75vh] flex items-center justify-center px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
        <div class="max-w-5xl mx-auto text-center">
            <p class="inline-flex px-3.5 py-1.5 rounded-full bg-slate-900/80 border border-slate-700 text-xs font-semibold text-cyan-300 mb-8">Online clinic appointments</p>

            <h1 class="text-4xl sm:text-6xl lg:text-7xl font-extrabold tracking-tight text-white mb-6 leading-[1.1] font-display">
                See the right doctor,
                <span class="block bg-gradient-to-r from-cyan-400 via-violet-400 to-indigo-400 bg-clip-text text-transparent">at a time that suits you</span>
            </h1>

            <p class="max-w-2xl mx-auto text-lg sm:text-xl text-slate-300 mb-10 leading-relaxed">
                Pick a specialist, choose a time that is really free, and manage every visit in one place.
            </p>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-4">
                <x-ui.button :href="route('booking')" size="lg">Book an appointment</x-ui.button>
                <x-ui.button href="#specialties" size="lg" variant="secondary">See specialties</x-ui.button>
            </div>

            @if ($doctorCount)
                <dl class="mt-14 grid grid-cols-3 gap-4 max-w-xl mx-auto">
                    @foreach (['Doctors' => $doctorCount, 'Treatments' => $serviceCount, 'Specialties' => count($specialties)] as $label => $count)
                        <div class="flex flex-col-reverse">
                            <dt class="text-xs sm:text-sm text-slate-400 mt-1">{{ $label }}</dt>
                            <dd class="text-3xl sm:text-4xl font-extrabold text-white font-display">{{ $count }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </section>

    <section id="how-it-works" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 scroll-mt-20">
        <h2 class="text-3xl sm:text-4xl font-bold text-white font-display text-center mb-12">How it works</h2>
        <ol class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach ([
                ['Choose your visit', 'Select a treatment and a doctor who offers it. You see the price before you start.'],
                ['Pick a time and pay', 'Choose a free time, then send your payment receipt online.'],
                ['Get confirmed', 'The clinic checks your payment and lets you know by email and in your account.'],
            ] as $step => [$title, $text])
                <li class="rounded-3xl p-8 bg-slate-900/40 border border-slate-800/80">
                    <span class="flex w-10 h-10 items-center justify-center rounded-full border border-cyan-400 text-cyan-300 font-bold mb-5" aria-hidden="true">{{ $step + 1 }}</span>
                    <h3 class="text-xl font-bold text-white mb-2 font-display">{{ $title }}</h3>
                    <p class="text-sm text-slate-300 leading-relaxed">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 space-y-6">
            <div class="rounded-3xl p-8 bg-slate-900/40 border border-slate-800/80">
                @svg('heroicon-o-calendar-days', 'w-8 h-8 text-violet-400 mb-4', ['aria-hidden' => 'true'])
                <h2 class="text-xl font-bold text-white mb-2 font-display">One time, one patient</h2>
                <p class="text-sm text-slate-300 leading-relaxed">Two people can't book the same time. If someone finishes first, you're asked to pick another.</p>
            </div>
            <div class="rounded-3xl p-8 bg-slate-900/40 border border-slate-800/80">
                @svg('heroicon-o-lock-closed', 'w-8 h-8 text-cyan-400 mb-4', ['aria-hidden' => 'true'])
                <h2 class="text-xl font-bold text-white mb-2 font-display">Private by design</h2>
                <p class="text-sm text-slate-300 leading-relaxed">Payment receipts are only open to clinic administrators, and access to clinical notes is logged.</p>
            </div>
        </div>

        <div class="lg:col-span-2 rounded-3xl p-6 sm:p-8 bg-slate-900/40 border border-slate-800/80">
            <h2 class="text-2xl font-bold text-white mb-6 font-display">Treatments you can book</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @forelse ($services as $service)
                    <a href="{{ route('booking', ['specialization' => $service->specialization->value]) }}" class="p-5 rounded-2xl bg-slate-950/60 border border-slate-800 hover:border-cyan-500/50 transition-colors">
                        <span class="text-xs text-cyan-300 font-semibold block">{{ $service->specialization->label() }}</span>
                        <span class="text-white font-semibold mt-1 block">{{ $service->name }}</span>
                        <span class="text-slate-400 text-sm mt-2 block">THB {{ number_format($service->price, 2) }}</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-400">Treatments will appear here once the clinic adds them.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section id="specialties" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 scroll-mt-20">
        <div class="text-center mb-12">
            <h2 class="text-3xl sm:text-4xl font-bold text-white font-display">Our specialties</h2>
            <p class="text-slate-400 mt-2">Choose one to see its treatments and prices.</p>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ($specialties as $specialty)
                <a href="{{ route('booking', ['specialization' => $specialty->value]) }}" class="p-5 sm:p-6 rounded-2xl border border-slate-800 bg-slate-900/40 hover:border-cyan-500/50 transition-colors">
                    @svg($specialty->icon(), 'w-8 h-8 text-cyan-400 mb-4', ['aria-hidden' => 'true'])
                    <h3 class="font-bold text-white font-display">{{ $specialty->label() }}</h3>
                    <p class="hidden sm:block text-sm text-slate-400 mt-1">{{ $specialty->summary() }}</p>
                </a>
            @endforeach
        </div>
    </section>
</x-layouts.app>
