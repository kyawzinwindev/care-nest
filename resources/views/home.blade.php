<x-layouts.app>
    <section class="bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 lg:py-20 grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div>
                <p class="text-sm font-semibold text-teal-700 mb-4">Online clinic appointments</p>

                <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900 leading-[1.1] font-display text-balance">
                    See the right doctor, <span class="text-blue-700">at a time that suits you</span>
                </h1>

                <p class="max-w-xl text-lg text-slate-700 mt-6 leading-relaxed">
                    Pick a specialist, choose a time that is really free, and manage every visit in one place.
                </p>

                <div class="mt-8 flex flex-col sm:flex-row gap-3">
                    <x-ui.button :href="route('booking')" size="lg">Book an appointment</x-ui.button>
                    <x-ui.button href="#specialties" size="lg" variant="secondary">See specialties</x-ui.button>
                </div>

                @if ($doctorCount)
                    <dl class="mt-10 pt-8 border-t border-slate-200 grid grid-cols-3 gap-4 max-w-md">
                        @foreach (['Doctors' => $doctorCount, 'Treatments' => $serviceCount, 'Specialties' => count($specialties)] as $label => $count)
                            <div class="flex flex-col-reverse">
                                <dt class="text-sm text-slate-600 mt-1">{{ $label }}</dt>
                                <dd class="text-3xl font-extrabold text-slate-900 font-display">{{ $count }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>

            <div class="rounded-2xl bg-blue-900 p-5 sm:p-8 shadow-lg">
                <h2 class="text-2xl font-bold text-white font-display">Find your appointment</h2>

                <form action="{{ route('booking') }}" method="GET" class="mt-5">
                    <label for="hero-specialty" class="block text-sm font-semibold text-blue-100 mb-2">What do you need help with?</label>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <select id="hero-specialty" name="specialization" class="w-full sm:flex-1 min-w-0 px-4 py-3 rounded-xl bg-white border border-white text-slate-900 focus-visible:outline-white">
                            <option value="">Any specialty</option>
                            @foreach ($specialties as $specialty)
                                <option value="{{ $specialty->value }}">{{ $specialty->label() }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-6 py-3 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold transition-colors focus-visible:outline-white">See treatments</button>
                    </div>
                </form>

                @if ($openings->isNotEmpty() || $doctors->isNotEmpty())
                    <div class="mt-6 pt-6 border-t border-blue-700">
                        <h3 class="text-sm font-semibold text-blue-100 mb-3">{{ $openings->isNotEmpty() ? 'Next available doctors' : 'Meet our doctors' }}</h3>
                        <ul class="space-y-2">
                            @foreach ($openings as $opening)
                                <x-doctor-row :doctor="$opening->schedule->doctor" :slot-time="$opening->startsAt()" />
                            @endforeach
                            @foreach ($doctors as $doctor)
                                <x-doctor-row :doctor="$doctor" />
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section id="how-it-works" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 scroll-mt-20">
        <h2 class="text-3xl sm:text-4xl font-bold text-slate-900 font-display text-center mb-12">How it works</h2>
        <ol class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach ([
                ['Choose your visit', 'Select a treatment and a doctor who offers it. You see the price before you start.'],
                ['Pick a time and pay', 'Choose a free time, then send your payment receipt online.'],
                ['Get confirmed', 'The clinic checks your payment and lets you know by email and in your account.'],
            ] as $step => [$title, $text])
                <li class="rounded-2xl p-8 bg-white border border-slate-200">
                    <span class="flex w-10 h-10 items-center justify-center rounded-full border border-blue-700 text-blue-700 font-bold mb-5" aria-hidden="true">{{ $step + 1 }}</span>
                    <h3 class="text-xl font-bold text-slate-900 mb-2 font-display">{{ $title }}</h3>
                    <p class="text-sm text-slate-700 leading-relaxed">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 space-y-6">
            <div class="rounded-2xl p-8 bg-white border border-slate-200">
                @svg('heroicon-o-calendar-days', 'w-8 h-8 text-teal-700 mb-4', ['aria-hidden' => 'true'])
                <h2 class="text-xl font-bold text-slate-900 mb-2 font-display">One time, one patient</h2>
                <p class="text-sm text-slate-700 leading-relaxed">Two people can't book the same time. If someone finishes first, you're asked to pick another.</p>
            </div>
            <div class="rounded-2xl p-8 bg-white border border-slate-200">
                @svg('heroicon-o-lock-closed', 'w-8 h-8 text-blue-700 mb-4', ['aria-hidden' => 'true'])
                <h2 class="text-xl font-bold text-slate-900 mb-2 font-display">Private by design</h2>
                <p class="text-sm text-slate-700 leading-relaxed">Payment receipts are only open to clinic administrators, and access to clinical notes is logged.</p>
            </div>
        </div>

        <div class="lg:col-span-2 rounded-2xl p-6 sm:p-8 bg-white border border-slate-200">
            <h2 class="text-2xl font-bold text-slate-900 mb-6 font-display">Treatments you can book</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @forelse ($services as $service)
                    <a href="{{ route('booking', ['specialization' => $service->specialization->value]) }}" class="p-5 rounded-2xl bg-white border border-slate-200 hover:border-blue-500 transition-colors">
                        <span class="text-xs text-blue-700 font-semibold block">{{ $service->specialization->label() }}</span>
                        <span class="text-slate-900 font-semibold mt-1 block">{{ $service->name }}</span>
                        <span class="text-slate-600 text-sm mt-2 block">THB {{ number_format($service->price, 2) }}</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-600">Treatments will appear here once the clinic adds them.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section id="specialties" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 scroll-mt-20">
        <div class="text-center mb-12">
            <h2 class="text-3xl sm:text-4xl font-bold text-slate-900 font-display">Our specialties</h2>
            <p class="text-slate-600 mt-2">Choose one to see its treatments and prices.</p>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ($specialties as $specialty)
                <a href="{{ route('booking', ['specialization' => $specialty->value]) }}" class="p-5 sm:p-6 rounded-2xl border border-slate-200 bg-white hover:border-blue-500 transition-colors">
                    @svg($specialty->icon(), 'w-8 h-8 text-blue-700 mb-4', ['aria-hidden' => 'true'])
                    <h3 class="font-bold text-slate-900 font-display">{{ $specialty->label() }}</h3>
                    <p class="hidden sm:block text-sm text-slate-600 mt-1">{{ $specialty->summary() }}</p>
                </a>
            @endforeach
        </div>
    </section>
</x-layouts.app>
